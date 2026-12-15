<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Client;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    /**
     * List outreach events with registration counts.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Event::withCount('registrations');

        if ($status = $request->string('status')->toString()) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($program = $request->string('program')->toString()) {
            if ($program !== 'all') {
                $query->where('program', $program);
            }
        }

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('event_code', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('veterinarian', 'like', $like)
                    ->orWhere('medicine_lot_no', 'like', $like);
            });
        }

        return response()->json([
            'data' => $query->orderByDesc('event_date')->orderByDesc('id')->get(),
        ]);
    }

    /**
     * Create a new veterinary outreach event.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'program' => ['required', 'in:v,l,c'],
            'title' => ['required', 'string', 'max:160'],
            'event_date' => ['required', 'date'],
            'time_window' => ['nullable', 'string', 'max:64'],
            'location' => ['required', 'string', 'max:160'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'veterinarian' => ['nullable', 'string', 'max:120'],
            'technician' => ['nullable', 'string', 'max:120'],
            'medicine_lot_no' => ['nullable', 'string', 'max:64'],
            'medicine_source' => ['nullable', 'string', 'max:120'],
            'medicine_expiry' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:160'],
            'slots' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string'],
        ]);

        $prefix = match ($data['program']) {
            'v' => 'RB',
            'c' => 'CS',
            default => 'LV',
        };
        $next = ((int) Event::max('id')) + 700;

        $event = Event::create([
            ...$data,
            'event_code' => "{$prefix}-2026-" . str_pad((string) $next, 4, '0', STR_PAD_LEFT),
            'status' => 'Upcoming',
            'slots' => $data['slots'] ?? 50,
        ]);

        AuditLogger::record($request->user(), 'Events', 'Created event', $event->event_code . ' · ' . $event->title, 'Event created');

        return response()->json(['data' => $event->loadCount('registrations')], 201);
    }

    /**
     * Update an existing event's details or status.
     */
    public function update(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'program' => ['sometimes', 'in:v,l,c'],
            'title' => ['sometimes', 'string', 'max:160'],
            'status' => ['sometimes', 'in:Upcoming,Ongoing,Closed,Cancelled'],
            'event_date' => ['sometimes', 'date'],
            'time_window' => ['nullable', 'string', 'max:64'],
            'location' => ['sometimes', 'string', 'max:160'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'veterinarian' => ['nullable', 'string', 'max:120'],
            'technician' => ['nullable', 'string', 'max:120'],
            'medicine_lot_no' => ['nullable', 'string', 'max:64'],
            'medicine_source' => ['nullable', 'string', 'max:120'],
            'medicine_expiry' => ['nullable', 'date'],
            'slots' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string'],
        ]);

        $event->update($data);

        AuditLogger::record($request->user(), 'Events', 'Updated event', $event->event_code . ' · ' . $event->title, 'Status: ' . $event->status);

        return response()->json(['data' => $event->loadCount('registrations')]);
    }

    /**
     * Delete an outreach event.
     */
    public function destroy(Request $request, Event $event): JsonResponse
    {
        $label = $event->event_code . ' · ' . $event->title;
        $event->delete();
        AuditLogger::record($request->user(), 'Events', 'Deleted event', $label, 'Event deleted');

        return response()->json(['ok' => true]);
    }

    /**
     * List registered clients and their animals for an event.
     */
    public function registrations(Event $event): JsonResponse
    {
        $regs = EventRegistration::with('client')
            ->where('event_id', $event->id)
            ->orderByDesc('registered_at')
            ->get();

        $animalIds = $regs->flatMap(fn (EventRegistration $r) => $r->animal_ids ?? [])->unique()->values();
        $animals = Animal::with('serviceRecords')->whereIn('id', $animalIds)->get()->keyBy('id');

        $regs->transform(function (EventRegistration $reg) use ($animals) {
            $reg->setAttribute(
                'animals',
                collect($reg->animal_ids ?? [])->map(fn ($id) => $animals->get($id))->filter()->values()
            );

            return $reg;
        });

        return response()->json(['event' => $event, 'data' => $regs]);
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
        ]);

        $reg = EventRegistration::create([
            'event_id' => $event->id,
            'client_id' => $data['client_id'],
            'animal_ids' => $data['animal_ids'],
            'status' => 'Approved',
            'registered_at' => now(),
        ]);

        $client = Client::find($data['client_id']);
        AuditLogger::record($request->user(), 'Events', 'Added registration', $event->event_code, ($client?->name ?? 'Client') . ' registered');

        return response()->json(['data' => $reg->load('client')], 201);
    }

    /**
     * Approve, reject, or complete a client's event registration.
     */
    public function updateRegistration(Request $request, Event $event, EventRegistration $registration): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Pending,Approved,Rejected,Completed'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $registration->update($data);
        AuditLogger::record(
            $request->user(),
            'Events',
            $data['status'] . ' registration',
            $event->event_code,
            ($registration->client?->name ?? 'Client') . ($data['rejection_reason'] ? ' · ' . $data['rejection_reason'] : '')
        );

        return response()->json(['data' => $registration->fresh('client')]);
    }
}
