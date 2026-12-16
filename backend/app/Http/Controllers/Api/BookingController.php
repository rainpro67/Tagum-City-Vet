<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingScheduleBlock;
use App\Models\Client;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class BookingController extends Controller
{
    public const TIME_SLOTS = [
        '08:00 AM - 09:00 AM',
        '09:00 AM - 10:00 AM',
        '10:00 AM - 11:00 AM',
        '01:00 PM - 02:00 PM',
        '02:00 PM - 03:00 PM',
        '03:00 PM - 04:00 PM',
        '04:00 PM - 05:00 PM',
    ];

    /**
     * List bookings with filters for search, status, place, service, program, date range, and time of day.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Booking::with('client.animals');

        if ($status = $request->string('status')->toString()) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($place = $request->string('visit_place')->toString()) {
            if ($place !== 'all') {
                $query->where('visit_place', $place);
            }
        }

        if ($service = $request->string('service')->toString()) {
            if ($service !== 'all') {
                $query->where('service', $service);
            }
        }

        if ($program = $request->string('program')->toString()) {
            if ($program !== 'all') {
                $query->where('program', $program);
            }
        }

        if ($timeOfDay = $request->string('time_of_day')->toString()) {
            if ($timeOfDay === 'morning') {
                $query->where('time_slot', 'like', '%AM -%');
            } elseif ($timeOfDay === 'afternoon') {
                $query->where('time_slot', 'not like', '%AM -%');
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('booking_date', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $query->whereDate('booking_date', '<=', $to);
        }

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('booking_code', 'like', $like)
                    ->orWhere('service', 'like', $like)
                    ->orWhere('visit_place', 'like', $like)
                    ->orWhere('barangay', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhere('booking_date', 'like', $like)
                    ->orWhere('time_slot', 'like', $like)
                    ->orWhereHas('client', fn (Builder $c) => $c->where('name', 'like', $like)->orWhere('client_code', 'like', $like));
            });
        }

        $filteredTotal = (clone $query)->count();

        $query->orderByRaw("CASE status WHEN 'Pending' THEN 0 WHEN 'Approved' THEN 1 WHEN 'Completed' THEN 2 WHEN 'Cancelled' THEN 3 WHEN 'Rejected' THEN 4 ELSE 5 END ASC")
            ->orderBy('booking_date')
            ->orderBy('id');

        $rawLimit = $request->input('limit');
        $limit = (is_numeric($rawLimit) && (int) $rawLimit > 0) ? min((int) $rawLimit, 500) : null;
        if ($limit !== null) {
            $query->limit($limit);
        }

        $bookings = $query->get();

        $this->hydrateAnimals($bookings);

        $places = Booking::query()->whereNotNull('visit_place')->where('visit_place', '!=', '')->distinct()->orderBy('visit_place')->pluck('visit_place')->values();
        $services = Booking::query()->whereNotNull('service')->where('service', '!=', '')->distinct()->orderBy('service')->pluck('service')->values();

        return response()->json([
            'data' => $bookings,
            'time_slots' => self::TIME_SLOTS,
            'meta' => [
                'total' => $filteredTotal,
                'total_all' => Booking::count(),
                'showing' => $bookings->count(),
                'has_more' => $limit !== null && $filteredTotal > $bookings->count(),
                'pending_count' => Booking::where('status', 'Pending')->count(),
                'places' => $places,
                'services' => $services,
            ],
        ]);
    }

    /**
     * Create a new client booking.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'program' => ['nullable', 'in:v,l,c'],
            'service' => ['required', 'string', 'max:120'],
            'visit_place' => ['required', 'string', 'max:80'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'animal_ids' => ['required', 'array', 'min:1'],
            'animal_ids.*' => ['integer', 'exists:animals,id'],
            'booking_date' => ['required', 'date'],
            'time_slot' => ['required', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]);

        $block = BookingScheduleBlock::where('schedule_date', $data['booking_date'])
            ->where('time_slot', $data['time_slot'])
            ->first();

        if (! $block || $block->is_blocked) {
            return response()->json([
                'message' => 'This time slot is locked. Turn it on in Manage Schedule before booking.',
            ], 422);
        }

        $client = Client::findOrFail($data['client_id']);

        $year = now()->format('Y');
        $prefix = "BK-{$year}-";
        $maxSuffix = Booking::where('booking_code', 'like', "{$prefix}%")
            ->pluck('booking_code')
            ->map(fn (string $code) => (int) substr($code, strlen($prefix)))
            ->max() ?? 100;
        $nextNum = max($maxSuffix + 1, ((int) Booking::max('id')) + 101);
        do {
            $bookingCode = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
            $nextNum++;
        } while (Booking::where('booking_code', $bookingCode)->exists());

        $program = $data['program'] ?? $this->inferProgram($data['service']);

        $booking = Booking::create([
            'booking_code' => $bookingCode,
            'client_id' => $client->id,
            'program' => $program,
            'service' => $data['service'],
            'visit_place' => $data['visit_place'],
            'barangay' => ($data['barangay'] ?? null) ?: $client->barangay,
            'animal_ids' => $data['animal_ids'],
            'booking_date' => $data['booking_date'],
            'time_slot' => $data['time_slot'],
            'status' => 'Approved',
            'notes' => $data['notes'] ?? '',
        ]);

        AuditLogger::record($request->user(), 'Bookings', 'Created booking', $booking->booking_code, $client->name . ' · ' . $booking->service);

        $booking->load('client');
        $this->hydrateAnimals(collect([$booking]));

        return response()->json(['data' => $booking], 201);
    }

    /**
     * Update booking status (Approved, Rejected, Completed, Cancelled).
     */
    public function updateStatus(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Pending,Approved,Rejected,Completed,Cancelled'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $booking->update([
            'status' => $data['status'],
            'rejection_reason' => $data['rejection_reason'] ?? $booking->rejection_reason,
        ]);

        AuditLogger::record(
            $request->user(),
            'Bookings',
            $data['status'] . ' booking',
            $booking->booking_code,
            $data['rejection_reason'] ?? 'Booking status updated to ' . $data['status']
        );

        $fresh = $booking->fresh('client');
        $this->hydrateAnimals(collect([$fresh]));

        return response()->json(['data' => $fresh]);
    }

    /**
     * Verify a client or pet ID (e.g. CL-2026-0001 or PET-2026-0001) and return their bookings and animals.
     */
    public function verifyClient(Request $request): JsonResponse
    {
        $code = trim($request->string('client_code')->toString());
        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Enter a client or pet ID first.'], 422);
        }

        $client = Client::with(['animals', 'bookings' => fn ($q) => $q->orderBy('booking_date')->orderByDesc('id')])
            ->where('client_code', $code)
            ->orWhereHas('animals', fn (Builder $a) => $a->where('animal_code', $code))
            ->orWhere('name', 'like', "%{$code}%")
            ->first();

        if (! $client) {
            return response()->json(['found' => false, 'message' => 'No client or pet found for that ID.'], 404);
        }

        $this->hydrateAnimals($client->bookings);

        return response()->json([
            'found' => true,
            'client' => $client,
            'bookings' => $client->bookings,
            'latest_booking' => $client->bookings->first(),
        ]);
    }

    /**
     * List 1-hour time slots for schedule management. Slots stay locked until turned on.
     */
    public function scheduleBlocks(Request $request): JsonResponse
    {
        $date = $request->string('date', now()->toDateString())->toString();

        return response()->json($this->buildSchedulePayload($date));
    }

    /**
     * Toggle a single 1-hour booking slot on or off for a given date.
     */
    public function toggleScheduleBlock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'schedule_date' => ['required', 'date'],
            'time_slot' => ['required', 'string', 'max:40'],
            'is_blocked' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $block = BookingScheduleBlock::updateOrCreate(
            ['schedule_date' => $data['schedule_date'], 'time_slot' => $data['time_slot']],
            ['is_blocked' => $data['is_blocked'], 'reason' => $data['reason'] ?? null]
        );

        AuditLogger::record(
            $request->user(),
            'Bookings',
            $data['is_blocked'] ? 'Locked booking slot' : 'Opened booking slot',
            $data['schedule_date'] . ' · ' . $data['time_slot'],
            $data['reason'] ?? 'Schedule updated'
        );

        return response()->json(['data' => $block]);
    }

    /**
     * Save all slot open/locked states for a given date in one batch.
     */
    public function saveScheduleBatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'schedule_date' => ['required', 'date'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.time_slot' => ['required', 'string', 'max:40'],
            'slots.*.is_open' => ['required', 'boolean'],
        ]);

        $date = $data['schedule_date'];
        $openCount = 0;

        foreach ($data['slots'] as $slot) {
            $isOpen = (bool) $slot['is_open'];
            if ($isOpen) {
                $openCount++;
            }

            BookingScheduleBlock::updateOrCreate(
                ['schedule_date' => $date, 'time_slot' => $slot['time_slot']],
                ['is_blocked' => ! $isOpen, 'reason' => $isOpen ? 'Open for bookings' : 'Locked']
            );
        }

        AuditLogger::record(
            $request->user(),
            'Bookings',
            'Updated booking schedule',
            $date,
            "{$openCount} of " . count(self::TIME_SLOTS) . ' hours open'
        );

        return response()->json($this->buildSchedulePayload($date));
    }

    private function buildSchedulePayload(string $date): array
    {
        $blocks = BookingScheduleBlock::where('schedule_date', $date)->get()->keyBy('time_slot');
        $bookingCounts = Booking::whereDate('booking_date', $date)
            ->whereNotIn('status', ['Cancelled', 'Rejected'])
            ->selectRaw('time_slot, COUNT(*) as cnt')
            ->groupBy('time_slot')
            ->pluck('cnt', 'time_slot');

        $slots = collect(self::TIME_SLOTS)->map(function (string $slot) use ($blocks, $bookingCounts) {
            $block = $blocks->get($slot);
            // Every time slot is locked by default until explicitly turned on (is_blocked = false).
            $isOpen = $block ? ! $block->is_blocked : false;
            $isMorning = str_contains($slot, 'AM -');

            return [
                'time_slot' => $slot,
                'period' => $isMorning ? 'morning' : 'afternoon',
                'is_open' => $isOpen,
                'is_blocked' => ! $isOpen,
                'booking_count' => (int) ($bookingCounts->get($slot) ?? 0),
                'reason' => $block?->reason,
            ];
        })->values();

        return [
            'date' => $date,
            'open_count' => $slots->where('is_open', true)->count(),
            'total_slots' => $slots->count(),
            'slots' => $slots,
        ];
    }

    private function hydrateAnimals(Collection $bookings): void
    {
        $allAnimalIds = $bookings->flatMap(fn (Booking $b) => $b->animal_ids ?? [])->unique()->values();
        if ($allAnimalIds->isEmpty()) {
            $bookings->each(fn (Booking $b) => $b->setAttribute('animals', collect()));

            return;
        }

        $animalsById = Animal::with('serviceRecords')->whereIn('id', $allAnimalIds)->get()->keyBy('id');
        $bookings->each(function (Booking $booking) use ($animalsById) {
            $booking->setAttribute(
                'animals',
                collect($booking->animal_ids ?? [])->map(fn ($id) => $animalsById->get($id))->filter()->values()
            );
        });
    }

    private function inferProgram(string $service): string
    {
        $lower = mb_strtolower($service);
        if (str_contains($lower, 'spay') || str_contains($lower, 'neuter') || str_contains($lower, 'castrat')) {
            return 'c';
        }
        if (str_contains($lower, 'deworm') || str_contains($lower, 'livestock') || str_contains($lower, 'vitamin')) {
            return 'l';
        }

        return 'v';
    }
}
