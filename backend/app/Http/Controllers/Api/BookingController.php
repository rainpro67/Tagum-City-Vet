<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingScheduleBlock;
use App\Models\Client;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public const TIME_SLOTS = [
        '08:00 AM - 09:00 AM',
        '09:00 AM - 10:00 AM',
        '10:00 AM - 11:00 AM',
        '11:00 AM - 12:00 PM',
        '01:00 PM - 02:00 PM',
        '02:00 PM - 03:00 PM',
        '03:00 PM - 04:00 PM',
    ];

    /**
     * List bookings with filters for search, status, place, program, and time of day.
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

        if ($program = $request->string('program')->toString()) {
            if ($program !== 'all') {
                $query->where('program', $program);
            }
        }

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('booking_code', 'like', $like)
                    ->orWhere('service', 'like', $like)
                    ->orWhere('visit_place', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $like)->orWhere('client_code', 'like', $like));
            });
        }

        $bookings = $query->orderByDesc('booking_date')->orderByDesc('id')->get();

        // Hydrate selected animal details cleanly for the frontend drawer/modal.
        $allAnimalIds = $bookings->flatMap(fn (Booking $b) => $b->animal_ids ?? [])->unique()->values();
        $animalsById = Animal::with('serviceRecords')->whereIn('id', $allAnimalIds)->get()->keyBy('id');

        $bookings->transform(function (Booking $booking) use ($animalsById) {
            $booking->setAttribute(
                'animals',
                collect($booking->animal_ids ?? [])->map(fn ($id) => $animalsById->get($id))->filter()->values()
            );

            return $booking;
        });

        return response()->json([
            'data' => $bookings,
            'time_slots' => self::TIME_SLOTS,
        ]);
    }

    /**
     * Create a new client booking.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'program' => ['required', 'in:v,l,c'],
            'service' => ['required', 'string', 'max:120'],
            'visit_place' => ['required', 'string', 'max:80'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'animal_ids' => ['required', 'array', 'min:1'],
            'animal_ids.*' => ['integer', 'exists:animals,id'],
            'booking_date' => ['required', 'date'],
            'time_slot' => ['required', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]);

        $blocked = BookingScheduleBlock::where('schedule_date', $data['booking_date'])
            ->where('time_slot', $data['time_slot'])
            ->where('is_blocked', true)
            ->exists();

        if ($blocked) {
            return response()->json(['message' => 'This time slot has been turned off in the schedule.'], 422);
        }

        $client = Client::findOrFail($data['client_id']);
        $nextNum = ((int) Booking::max('id')) + 101;

        $booking = Booking::create([
            'booking_code' => 'BK-2026-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT),
            'client_id' => $client->id,
            'program' => $data['program'],
            'service' => $data['service'],
            'visit_place' => $data['visit_place'],
            'barangay' => $data['barangay'] ?: $client->barangay,
            'animal_ids' => $data['animal_ids'],
            'booking_date' => $data['booking_date'],
            'time_slot' => $data['time_slot'],
            'status' => 'Approved',
            'notes' => $data['notes'] ?? '',
        ]);

        AuditLogger::record($request->user(), 'Bookings', 'Created booking', $booking->booking_code, $client->name . ' · ' . $booking->service);

        return response()->json(['data' => $booking->load('client')], 201);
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

        return response()->json(['data' => $booking->fresh('client')]);
    }

    /**
     * Verify a client ID (e.g. CL-2026-0001) and return their bookings and registered animals.
     */
    public function verifyClient(Request $request): JsonResponse
    {
        $code = trim($request->string('client_code')->toString());
        $client = Client::with(['animals', 'bookings' => fn ($q) => $q->orderByDesc('booking_date')])
            ->where('client_code', $code)
            ->orWhere('name', 'like', "%{$code}%")
            ->first();

        if (! $client) {
            return response()->json(['found' => false, 'message' => 'No client found for that ID.'], 404);
        }

        return response()->json([
            'found' => true,
            'client' => $client,
            'latest_booking' => $client->bookings->first(),
        ]);
    }

    /**
     * List blocked time slots for schedule management.
     */
    public function scheduleBlocks(Request $request): JsonResponse
    {
        $date = $request->string('date', now()->toDateString())->toString();
        $blocks = BookingScheduleBlock::where('schedule_date', $date)->get()->keyBy('time_slot');

        $slots = collect(self::TIME_SLOTS)->map(fn (string $slot) => [
            'time_slot' => $slot,
            'is_blocked' => (bool) ($blocks->get($slot)?->is_blocked ?? false),
            'reason' => $blocks->get($slot)?->reason,
        ]);

        return response()->json(['date' => $date, 'slots' => $slots]);
    }

    /**
     * Toggle a 1-hour booking slot on or off for a given date.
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
            $data['is_blocked'] ? 'Blocked booking slot' : 'Opened booking slot',
            $data['schedule_date'] . ' · ' . $data['time_slot'],
            $data['reason'] ?? 'Schedule updated'
        );

        return response()->json(['data' => $block]);
    }
}
