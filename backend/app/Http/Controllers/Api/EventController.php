<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Client;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    /**
     * List outreach events with registration counts, filters, and optional pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Event::withCount([
            'registrations',
            'registrations as pending_registrations_count' => fn (Builder $q) => $q->where('status', 'Pending'),
            'registrations as approved_registrations_count' => fn (Builder $q) => $q->where('status', 'Approved'),
            'registrations as completed_registrations_count' => fn (Builder $q) => $q->where('status', 'Completed'),
            'registrations as active_registrations_count' => fn (Builder $q) => $q->whereIn('status', ['Pending', 'Approved', 'Completed']),
        ]);

        if ($rawStatus = $request->string('status')->toString()) {
            $status = $this->normalizeEventStatus($rawStatus);
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($program = $request->string('program')->toString()) {
            if ($program !== 'all') {
                $query->where('program', $program);
            }
        }

        if ($vet = trim($request->string('veterinarian')->toString())) {
            if ($vet !== 'all') {
                $query->where('veterinarian', $vet);
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('event_date', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $query->whereDate('event_date', '<=', $to);
        }

        if ($slotsFilter = $request->string('slots_filter')->toString()) {
            if ($slotsFilter === 'open') {
                $query->whereRaw('(SELECT COUNT(*) FROM event_registrations WHERE event_registrations.event_id = events.id AND event_registrations.status IN (\'Pending\', \'Approved\', \'Completed\')) < events.slots');
            } elseif ($slotsFilter === 'full') {
                $query->whereRaw('(SELECT COUNT(*) FROM event_registrations WHERE event_registrations.event_id = events.id AND event_registrations.status IN (\'Pending\', \'Approved\', \'Completed\')) >= events.slots');
            } elseif ($slotsFilter === 'pending') {
                $query->whereHas('registrations', fn (Builder $q) => $q->where('status', 'Pending'));
            }
        }

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('event_code', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('barangay', 'like', $like)
                    ->orWhere('veterinarian', 'like', $like)
                    ->orWhere('medicine_lot_no', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhere('event_date', 'like', $like);
            });
        }

        $filteredTotal = (clone $query)->count();

        $query->orderByRaw("CASE status WHEN 'Ongoing' THEN 0 WHEN 'Upcoming' THEN 1 WHEN 'Closed' THEN 2 WHEN 'Cancelled' THEN 3 ELSE 4 END ASC")
            ->orderBy('event_date')
            ->orderBy('id');

        $rawLimit = $request->input('limit');
        $limit = (is_numeric($rawLimit) && (int) $rawLimit > 0) ? min((int) $rawLimit, 500) : null;
        if ($limit !== null) {
            $query->limit($limit);
        }

        $events = $query->get();

        $vets = Event::query()
            ->whereNotNull('veterinarian')
            ->where('veterinarian', '!=', '')
            ->distinct()
            ->orderBy('veterinarian')
            ->pluck('veterinarian')
            ->values();

        return response()->json([
            'data' => $events,
            'meta' => [
                'total' => $filteredTotal,
                'total_all' => Event::count(),
                'showing' => $events->count(),
                'has_more' => $limit !== null && $filteredTotal > $events->count(),
                'veterinarians' => $vets,
            ],
        ]);
    }

    public function show(Event $event): JsonResponse
    {
        return response()->json(['data' => $this->loadEventWithCounts($event)]);
    }

    /**
     * Create a new veterinary outreach event (stays hidden/Pending until started).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'program' => ['required', 'in:v,l,c'],
            'title' => ['required', 'string', 'max:160'],
            'event_date' => ['required', 'date'],
            'time_window' => ['required', 'string', 'max:64'],
            'location' => ['required', 'string', 'max:160'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'veterinarian' => ['required', 'string', 'max:120'],
            'technician' => ['nullable', 'string', 'max:120'],
            'medicine_lot_no' => ['required', 'string', 'max:64'],
            'medicine_type' => ['required', 'string', 'max:80'],
            'medicine_source' => ['nullable', 'string', 'max:120'],
            'medicine_expiry' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:160'],
            'slots' => ['required', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string'],
        ]);

        $prefix = match ($data['program']) {
            'v' => 'RB',
            'c' => 'CS',
            default => 'LV',
        };
        $year = now()->format('Y');
        $codePrefix = "{$prefix}-{$year}-";
        $maxSuffix = Event::where('event_code', 'like', "{$codePrefix}%")
            ->pluck('event_code')
            ->map(fn (string $code) => (int) substr($code, strlen($codePrefix)))
            ->max() ?? 699;
        $next = max($maxSuffix + 1, ((int) Event::max('id')) + 700);
        do {
            $eventCode = $codePrefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Event::where('event_code', $eventCode)->exists());

        $event = Event::create([
            ...$data,
            'event_code' => $eventCode,
            'status' => 'Upcoming',
        ]);

        AuditLogger::record($request->user(), 'Events', 'Created event', $event->event_code . ' · ' . $event->title, 'Event created (pending publish)');

        return response()->json(['data' => $this->loadEventWithCounts($event)], 201);
    }

    /**
     * Update an existing event's details or status. Live (Ongoing) events lock detail edits.
     */

    public function update(Request $request, Event $event): JsonResponse
    {
        if ($request->exists('status')) {
            return response()->json([
                'message' => 'Use the start or end event action to change event status.',
            ], 422);
        }

        $data = $request->validate([
            'program' => ['sometimes', 'in:v,l,c'],
            'title' => ['sometimes', 'string', 'max:160'],
            'event_date' => ['sometimes', 'date'],
            'time_window' => ['nullable', 'string', 'max:64'],
            'location' => ['sometimes', 'string', 'max:160'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'veterinarian' => ['nullable', 'string', 'max:120'],
            'technician' => ['nullable', 'string', 'max:120'],
            'medicine_lot_no' => ['nullable', 'string', 'max:64'],
            'medicine_type' => ['nullable', 'string', 'max:80'],
            'medicine_source' => ['nullable', 'string', 'max:120'],
            'medicine_expiry' => ['nullable', 'date'],
            'slots' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($event->status === 'Ongoing' && $data !== []) {
            return response()->json([
                'message' => 'This event is live. Edit is locked because clients can already see it.',
            ], 422);
        }

        $event->update($data);

        AuditLogger::record($request->user(), 'Events', 'Updated event', $event->event_code . ' · ' . $event->title, 'Event details updated');

        return response()->json(['data' => $this->loadEventWithCounts($event->fresh())]);
    }

    public function startEvent(Request $request, Event $event): JsonResponse
    {
        if ($event->status !== 'Upcoming') {
            return response()->json(['message' => 'Only pending events can be started.'], 422);
        }

        $event->update(['status' => 'Ongoing']);
        AuditLogger::record($request->user(), 'Events', 'Started event', $event->event_code . ' · ' . $event->title, 'Event published');

        return response()->json(['data' => $this->loadEventWithCounts($event->fresh())]);
    }

    /**
     * End a live event, cancelling remaining Approved (no-show) and rejecting remaining Pending registrations.
     */
    public function endEvent(Request $request, Event $event): JsonResponse
    {
        [$cancelledCount, $rejectedCount] = DB::transaction(function () use ($event) {
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);
            if ($lockedEvent->status !== 'Ongoing') {
                abort(422, 'Only live events can be ended.');
            }

            $cancelledCount = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('status', 'Approved')
                ->update([
                    'status' => 'Cancelled',
                    'rejection_reason' => 'Did not show up (event ended)',
                ]);

            $rejectedCount = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('status', 'Pending')
                ->update([
                    'status' => 'Rejected',
                    'rejection_reason' => 'Event ended',
                ]);

            $lockedEvent->update(['status' => 'Closed']);

            return [$cancelledCount, $rejectedCount];
        });

        AuditLogger::record(
            $request->user(),
            'Events',
            'Ended event',
            $event->event_code . ' · ' . $event->title,
            "{$cancelledCount} approved cancelled, {$rejectedCount} pending rejected"
        );

        return response()->json([
            'data' => $this->loadEventWithCounts($event->fresh()),
            'cancelled_count' => $cancelledCount,
            'rejected_count' => $rejectedCount,
        ]);
    }

    /**
     * Delete a pending/draft outreach event. Live events cannot be deleted.
     */
    public function destroy(Request $request, Event $event): JsonResponse
    {
        if ($event->status === 'Ongoing') {
            return response()->json([
                'message' => 'This event is live. Delete is locked because clients can already see it.',
            ], 422);
        }

        $label = $event->event_code . ' · ' . $event->title;
        $event->delete();
        AuditLogger::record($request->user(), 'Events', 'Deleted event', $label, 'Event deleted');

        return response()->json(['ok' => true]);
    }

    /**
     * Verify a client or pet ID and return their event registrations.
     */
    public function verifyClient(Request $request): JsonResponse
    {
        $code = trim($request->string('client_code')->toString());
        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Enter a client or pet ID first.'], 422);
        }

        $client = Client::with(['animals'])
            ->where('client_code', $code)
            ->orWhereHas('animals', fn (Builder $a) => $a->where('animal_code', $code))
            ->orWhere('name', 'like', "%{$code}%")
            ->first();

        if (! $client) {
            return response()->json(['found' => false, 'message' => 'No client or pet found for that ID.'], 404);
        }

        $regs = EventRegistration::with('event')
            ->where('client_id', $client->id)
            ->orderByDesc('registered_at')
            ->orderByDesc('id')
            ->get();

        $this->hydrateRegistrationAnimals($regs);

        return response()->json([
            'found' => true,
            'client' => $client,
            'registrations' => $regs,
        ]);
    }

    /**
     * List registered clients and their animals for an event with optional filters.
     */
    public function registrations(Request $request, Event $event): JsonResponse
    {
        $regs = EventRegistration::with('client')
            ->where('event_id', $event->id)
            ->orderByRaw("CASE status WHEN 'Pending' THEN 0 WHEN 'Approved' THEN 1 WHEN 'Completed' THEN 2 WHEN 'Rejected' THEN 3 WHEN 'Cancelled' THEN 4 ELSE 5 END ASC")
            ->orderByDesc('registered_at')
            ->orderByDesc('id')
            ->get();

        $this->hydrateRegistrationAnimals($regs);

        $animalTypes = $regs->flatMap(fn (EventRegistration $r) => collect($r->animals ?? [])->pluck('category'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $counts = [
            'taken' => $regs->whereIn('status', ['Pending', 'Approved', 'Completed'])->count(),
            'pending' => $regs->where('status', 'Pending')->count(),
            'approved' => $regs->where('status', 'Approved')->count(),
            'completed' => $regs->where('status', 'Completed')->count(),
        ];

        $filtered = $regs;

        if ($status = $request->string('status')->toString()) {
            if ($status !== 'all') {
                $filtered = $filtered->where('status', $status)->values();
            }
        }

        if ($animal = trim($request->string('animal')->toString())) {
            if ($animal !== 'all') {
                $filtered = $filtered->filter(function (EventRegistration $r) use ($animal) {
                    return collect($r->animals ?? [])->contains(fn ($a) => strcasecmp((string) $a->category, $animal) === 0);
                })->values();
            }
        }

        if ($q = mb_strtolower(trim($request->string('q')->toString()))) {
            $filtered = $filtered->filter(function (EventRegistration $r) use ($q) {
                $haystack = implode(' ', [
                    $r->client?->name,
                    $r->client?->client_code,
                    $r->client?->contact,
                    $r->client?->address,
                    $r->client?->barangay,
                    $r->status,
                ]);

                return str_contains(mb_strtolower($haystack), $q);
            })->values();
        }

        return response()->json([
            'event' => $this->loadEventWithCounts($event),
            'data' => $filtered->values(),
            'meta' => [
                'counts' => $counts,
                'animals' => $animalTypes,
            ],
        ]);
    }

    /**
     * Register a client (by client_id) into an event.
     */
    public function storeRegistration(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'animal_ids' => ['required', 'array', 'min:1'],
            'animal_ids.*' => ['integer', 'exists:animals,id'],
            'status' => ['sometimes', 'in:Pending,Approved'],
        ]);

        $reg = EventRegistration::create([
            'event_id' => $event->id,
            'client_id' => $data['client_id'],
            'animal_ids' => $data['animal_ids'],
            'status' => $data['status'] ?? 'Approved',
            'registered_at' => now(),
        ]);

        $client = Client::find($data['client_id']);
        AuditLogger::record($request->user(), 'Events', 'Added registration', $event->event_code, ($client?->name ?? 'Client') . ' registered');

        $reg->load('client');
        $this->hydrateRegistrationAnimals(collect([$reg]));

        return response()->json(['data' => $reg], 201);
    }

    /**
     * Approve, reject, complete, or cancel a client's event registration.
     */
    public function updateRegistration(Request $request, Event $event, EventRegistration $registration): JsonResponse
    {
        abort_unless($registration->event_id === $event->id, 404);
        abort_unless($event->status === 'Ongoing', 422, 'Registrations can only be updated while the event is live.');

        $data = $request->validate([
            'status' => ['required', 'in:Pending,Approved,Rejected,Completed,Cancelled'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $allowedTransitions = [
            'Pending' => ['Approved', 'Rejected'],
            'Approved' => ['Completed', 'Cancelled'],
        ];
        if (! in_array($data['status'], $allowedTransitions[$registration->status] ?? [], true)) {
            return response()->json([
                'message' => "A {$registration->status} registration cannot be marked {$data['status']}.",
            ], 422);
        }

        $registration->update($data);
        AuditLogger::record(
            $request->user(),
            'Events',
            $data['status'] . ' registration',
            $event->event_code,
            ($registration->client?->name ?? 'Client') . (! empty($data['rejection_reason']) ? ' · ' . $data['rejection_reason'] : '')
        );

        $fresh = $registration->fresh('client');
        $this->hydrateRegistrationAnimals(collect([$fresh]));

        return response()->json(['data' => $fresh]);
    }

    /**
 * Approve, reject or complete ONE animal inside a registration.
 * The medicine lot is already set on the event, so nothing is asked here.
 */
public function updateRegistrationAnimal(Request $request, Event $event, EventRegistration $registration, string $animalId): JsonResponse
{
    abort_unless($registration->event_id === $event->id, 404);
    abort_unless($event->status === 'Ongoing', 422, 'Animals can only be updated while the event is live.');

    $data = $request->validate([
        'status' => ['required', 'in:Approved,Completed,Rejected'],
        'reason' => ['nullable', 'string', 'max:255'],
    ]);

    $ids = array_map('strval', $registration->animal_ids ?? []);
    abort_unless(in_array($animalId, $ids, true), 404, 'That animal is not in this registration.');

    if (! in_array($registration->status, ['Pending', 'Approved'], true)) {
        return response()->json([
            'message' => "A {$registration->status} registration cannot be changed.",
        ], 422);
    }

    $statuses = $this->animalStatusesOf($registration);
    $current = $statuses[$animalId]['status'] ?? $registration->status;

    $allowedTransitions = [
        'Pending' => ['Approved', 'Rejected'],
        'Approved' => ['Completed'],
    ];
    if (! in_array($data['status'], $allowedTransitions[$current] ?? [], true)) {
        return response()->json([
            'message' => "A {$current} animal cannot be marked {$data['status']}.",
        ], 422);
    }

    $statuses[$animalId] = [
        'status' => $data['status'],
        'reason' => $data['status'] === 'Rejected' ? ($data['reason'] ?? null) : null,
    ];

    $registration->animal_statuses = json_encode($statuses);
    $registration->save();

    AuditLogger::record(
        $request->user(),
        'Events',
        $data['status'] . ' animal',
        $event->event_code,
        ($registration->client?->name ?? 'Client') . ' · animal #' . $animalId
            . (! empty($data['reason']) ? ' · ' . $data['reason'] : '')
    );

    $fresh = $registration->fresh('client');
    $this->hydrateRegistrationAnimals(collect([$fresh]));

    return response()->json(['data' => $fresh]);
}

    private function normalizeEventStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'published', 'ongoing' => 'Ongoing',
            'pending', 'upcoming' => 'Upcoming',
            'completed', 'closed' => 'Closed',
            'cancelled' => 'Cancelled',
            'all' => 'all',
            default => $status,
        };
    }

    private function loadEventWithCounts(Event $event): Event
    {
        return $event->loadCount([
            'registrations',
            'registrations as pending_registrations_count' => fn (Builder $q) => $q->where('status', 'Pending'),
            'registrations as approved_registrations_count' => fn (Builder $q) => $q->where('status', 'Approved'),
            'registrations as completed_registrations_count' => fn (Builder $q) => $q->where('status', 'Completed'),
            'registrations as active_registrations_count' => fn (Builder $q) => $q->whereIn('status', ['Pending', 'Approved', 'Completed']),
        ]);
    }

    private function animalStatusesOf(EventRegistration $reg): array
{
    $raw = $reg->getAttributes()['animal_statuses'] ?? null;
    if (is_string($raw)) {
        $raw = json_decode($raw, true);
    }

    return is_array($raw) ? $raw : [];
}

private function hydrateRegistrationAnimals(Collection $regs): void
{
    $animalIds = $regs->flatMap(fn (EventRegistration $r) => $r->animal_ids ?? [])->unique()->values();
    if ($animalIds->isEmpty()) {
        $regs->each(fn (EventRegistration $r) => $r->setAttribute('animals', collect()));

        return;
    }

    $animals = Animal::with('serviceRecords')->whereIn('id', $animalIds)->get()->keyBy('id');
    $regs->each(function (EventRegistration $reg) use ($animals) {
        $statuses = $this->animalStatusesOf($reg);

        $list = collect($reg->animal_ids ?? [])
            ->map(function ($id) use ($animals, $statuses) {
                $animal = $animals->get($id);
                if (! $animal) {
                    return null;
                }

                // Clone so the same animal in two registrations doesn't share a status
                $animal = clone $animal;
                $entry = $statuses[(string) $id] ?? null;
                $animal->setAttribute('event_status', $entry['status'] ?? null);
                $animal->setAttribute('event_reason', $entry['reason'] ?? null);

                return $animal;
            })
            ->filter()
            ->values();

        $reg->setAttribute('animals', $list);
    });
}
}
