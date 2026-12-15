<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    private const SLOT_HOURS = [8, 9, 10, 13, 14, 15, 16];

    private const SLOT_CAPACITY = 20;

    private const STATUSES = ['Pending', 'Approved', 'Completed', 'Rejected', 'Cancelled'];

    public function index(Request $request): JsonResponse
    {
        $toRules = ['sometimes', 'date_format:Y-m-d'];
        if ($request->filled('from')) {
            $toRules[] = 'after_or_equal:from';
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(self::STATUSES)],
            'where' => ['sometimes', 'string', Rule::in(['Clinic', 'Home visit'])],
            'service' => ['sometimes', 'string', 'max:100'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => $toRules,
            'q' => ['sometimes', 'string', 'max:200'],
        ]);

        $query = Booking::query();

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (isset($validated['where'])) {
            $query->where('booking_where', $validated['where']);
        }
        if (isset($validated['service'])) {
            $query->where('service', $validated['service']);
        }
        if (isset($validated['from'])) {
            $query->whereDate('booking_date', '>=', $validated['from']);
        }
        if (isset($validated['to'])) {
            $query->whereDate('booking_date', '<=', $validated['to']);
        }
        if (! empty($validated['q'])) {
            $term = '%'.addcslashes($validated['q'], '\\%_').'%';
            $query->where(function ($query) use ($term): void {
                $query->where('id', 'like', $term)
                    ->orWhere('client_id', 'like', $term)
                    ->orWhere('client_name', 'like', $term)
                    ->orWhere('location', 'like', $term)
                    ->orWhere('service', 'like', $term)
                    ->orWhere('address', 'like', $term);
            });
        }

        $bookings = $query->orderBy('booking_date')->orderBy('booking_hour')->get();

        return response()->json([
            'data' => $bookings->map(fn (Booking $booking): array => $this->bookingPayload($booking)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'clientId' => ['nullable', 'string', 'max:100'],
            'clientName' => ['required', 'string', 'max:255'],
            'where' => ['required', 'string', Rule::in(['Clinic', 'Home visit'])],
            'location' => ['required', 'string', 'max:255'],
            'service' => ['required', 'string', 'max:100'],
            'date' => ['required', 'date_format:Y-m-d'],
            'hour' => ['required', 'integer', Rule::in(self::SLOT_HOURS)],
            'contact' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'animals' => ['sometimes', 'array'],
            'animals.*' => ['array'],
            'animals.*.id' => ['nullable', 'string', 'max:100'],
            'animals.*.category' => ['nullable', 'string', Rule::in(['pet', 'livestock'])],
            'animals.*.name' => ['nullable', 'string', 'max:255'],
            'animals.*.species' => ['nullable', 'string', 'max:100'],
            'animals.*.breed' => ['nullable', 'string', 'max:100'],
            'animals.*.sex' => ['nullable', 'string', 'max:50'],
            'animals.*.age' => ['nullable', 'string', 'max:100'],
            'animals.*.headCount' => ['nullable', 'integer', 'min:1'],
            'animals.*.healthStatus' => ['nullable', 'string', 'max:100'],
            'animals.*.status' => ['nullable', 'string', 'max:50'],
            'animals.*.reason' => ['nullable', 'string', 'max:200'],
        ]);

        $booking = DB::transaction(function () use ($validated): Booking {
            $schedule = BookingSchedule::query()
                ->whereKey($validated['date'])
                ->lockForUpdate()
                ->first();

            if (! $schedule || ! in_array((int) $validated['hour'], $schedule->hours ?? [], true)) {
                abort(422, 'That time slot is not open. Update the schedule and try again.');
            }

            $occupied = Booking::query()
                ->whereDate('booking_date', $validated['date'])
                ->where('booking_hour', $validated['hour'])
                ->whereNotIn('status', ['Rejected', 'Cancelled'])
                ->count();

            if ($occupied >= self::SLOT_CAPACITY) {
                abort(422, 'That time slot is full. Choose another time.');
            }

            do {
                $id = sprintf('BK-%s-%s', now()->format('Y'), strtoupper(Str::random(8)));
            } while (Booking::query()->whereKey($id)->exists());

            return Booking::query()->create([
                'id' => $id,
                'client_id' => $validated['clientId'] ?? null,
                'client_name' => trim($validated['clientName']),
                'booking_where' => $validated['where'],
                'location' => $validated['location'],
                'service' => $validated['service'],
                'booking_date' => $validated['date'],
                'booking_hour' => $validated['hour'],
                'status' => 'Pending',
                'contact' => $validated['contact'] ?? '',
                'address' => $validated['address'] ?? '',
                'notes' => $validated['notes'] ?? '',
                'animals' => $validated['animals'] ?? [],
            ]);
        });

        return response()->json([
            'data' => $this->bookingPayload($booking),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id): JsonResponse {
            $booking = Booking::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $incomingAnimals = $request->input('animals', []);
            $animalApprovalRequested = is_array($incomingAnimals)
                && collect($incomingAnimals)->contains(function ($animal) use ($booking): bool {
                    if (! is_array($animal) || $this->normalizedAnimalStatus($animal['status'] ?? '') !== 'approved') {
                        return false;
                    }

                    $current = collect($booking->animals ?? [])->firstWhere('id', $animal['id'] ?? null);

                    return $this->normalizedAnimalStatus($current['status'] ?? 'pending') === 'pending';
                });
            $approvalRequested = $booking->status === 'Pending'
                && $request->input('status') === 'Approved';
            $conditionalMedicineApproval = $approvalRequested
                && $this->serviceHasOptionalMedicine($booking->service);
            $serviceRequiresMedicine = $this->serviceAlwaysUsesMedicine($booking->service);
            $requiresLotNumber = ! $booking->lot_no
                && (($approvalRequested && ($serviceRequiresMedicine
                        || ($conditionalMedicineApproval && $request->boolean('medicineUsed'))))
                    || ($booking->status === 'Approved' && $animalApprovalRequested && $serviceRequiresMedicine));

            $validated = $request->validate([
                'status' => ['sometimes', 'string', Rule::in(self::STATUSES)],
                'lotNo' => $requiresLotNumber
                    ? ['required', 'string', 'max:100']
                    : ['sometimes', 'nullable', 'string', 'max:100'],
                'reason' => ['sometimes', 'nullable', 'string', 'max:1000'],
                'cancelledBy' => ['sometimes', 'nullable', 'string', 'max:255'],
                'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
                'medicineUsed' => $conditionalMedicineApproval
                    ? ['required', 'boolean']
                    : ['sometimes', 'boolean'],
                'animals' => ['sometimes', 'array'],
                'animals.*' => ['array'],
                'animals.*.id' => ['required', 'string', 'max:100'],
                'animals.*.category' => ['nullable', 'string', Rule::in(['pet', 'livestock'])],
                'animals.*.name' => ['nullable', 'string', 'max:255'],
                'animals.*.species' => ['nullable', 'string', 'max:100'],
                'animals.*.breed' => ['nullable', 'string', 'max:100'],
                'animals.*.sex' => ['nullable', 'string', 'max:50'],
                'animals.*.age' => ['nullable', 'string', 'max:100'],
                'animals.*.headCount' => ['nullable', 'integer', 'min:1'],
                'animals.*.healthStatus' => ['nullable', 'string', 'max:100'],
                'animals.*.status' => ['nullable', 'string', 'max:50'],
                'animals.*.reason' => ['nullable', 'string', 'max:200'],
            ]);

            if ($conditionalMedicineApproval && ! $validated['medicineUsed']) {
                if (! empty($validated['lotNo'])) {
                    throw ValidationException::withMessages([
                        'lotNo' => 'A lot number cannot be saved when no medicine is used.',
                    ]);
                }
                $validated['lotNo'] = null;
            }

            if (($validated['status'] ?? null) === 'Pending' && $booking->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'status' => 'A booking cannot be returned to pending after review.',
                ]);
            }

            if (($validated['status'] ?? null) === 'Completed') {
                if ($booking->status !== 'Approved') {
                    throw ValidationException::withMessages([
                        'status' => 'Only approved bookings can be completed.',
                    ]);
                }

                if (array_key_exists('animals', $validated)) {
                    throw ValidationException::withMessages([
                        'animals' => 'Complete the booking without submitting animal changes.',
                    ]);
                }

                $hasPendingAnimals = array_filter(
                    $booking->animals ?? [],
                    fn (array $animal): bool => $this->normalizedAnimalStatus($animal['status'] ?? 'pending') === 'pending',
                );
                if ($hasPendingAnimals !== []) {
                    throw ValidationException::withMessages([
                        'animals' => 'Review every animal before completing the booking.',
                    ]);
                }

                $eligible = array_filter(
                    $booking->animals ?? [],
                    fn (array $animal): bool => $this->normalizedAnimalStatus($animal['status'] ?? 'pending') === 'approved',
                );
                if ($eligible === []) {
                    throw ValidationException::withMessages([
                        'status' => 'There are no approved animals to complete.',
                    ]);
                }
                $validated['animals'] = $booking->animals ?? [];
                foreach ($validated['animals'] as &$animal) {
                    if ($this->normalizedAnimalStatus($animal['status'] ?? 'pending') === 'approved') {
                        $animal['status'] = 'Completed';
                    }
                }
                unset($animal);
            } elseif (array_key_exists('animals', $validated)) {
                if (in_array($booking->status, ['Rejected', 'Cancelled', 'Completed'], true)) {
                    throw ValidationException::withMessages([
                        'animals' => 'Animals cannot be changed after a booking is closed.',
                    ]);
                }
                if ($booking->status !== 'Approved') {
                    throw ValidationException::withMessages([
                        'animals' => 'Animals can only be reviewed after the booking is approved.',
                    ]);
                }

                $validated['animals'] = $this->mergeAnimals($booking->animals ?? [], $validated['animals']);
                $this->validateAnimalTransitions(
                    $booking->animals ?? [],
                    $validated['animals'],
                    $booking->status,
                );
            }

            if (array_key_exists('animals', $validated)) {
                $validated['animals'] = $this->recordAnimalCompletions(
                    $booking,
                    $booking->animals ?? [],
                    $validated['animals'],
                );
            }

            $fields = [
                'status' => 'status',
                'reason' => 'reason',
                'cancelledBy' => 'cancelled_by',
                'notes' => 'notes',
                'animals' => 'animals',
                'lotNo' => 'lot_no',
            ];
            foreach ($fields as $input => $column) {
                if (array_key_exists($input, $validated)) {
                    $booking->{$column} = $validated[$input];
                }
            }

            $animals = $booking->animals ?? [];
            $statuses = array_map(
                fn (array $animal): string => $this->normalizedAnimalStatus($animal['status'] ?? 'pending'),
                $animals,
            );
            $liveStatuses = array_values(array_filter($statuses, fn (string $status): bool => $status !== 'rejected'));

            if (
                $booking->status === 'Approved'
                && $liveStatuses !== []
                && ! in_array('pending', $liveStatuses, true)
                && ! in_array('approved', $liveStatuses, true)
            ) {
                $booking->status = 'Completed';
            }

            $booking->save();

            return response()->json([
                'data' => $this->bookingPayload($booking->refresh()),
            ]);
        });
    }

    public function schedule(): JsonResponse
    {
        $schedule = BookingSchedule::query()
            ->orderBy('schedule_date')
            ->get()
            ->mapWithKeys(fn (BookingSchedule $day): array => [
                $day->schedule_date => $day->hours ?? [],
            ]);

        return response()->json(['data' => $schedule]);
    }

    public function saveSchedule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'hours' => ['required', 'array'],
            'hours.*' => ['required', 'integer', 'distinct', Rule::in(self::SLOT_HOURS)],
        ]);

        $hours = array_values(array_unique(array_map('intval', $validated['hours'])));
        sort($hours);

        BookingSchedule::query()->updateOrCreate(
            ['schedule_date' => $validated['date']],
            ['hours' => $hours],
        );

        return $this->schedule();
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingPayload(Booking $booking): array
    {
        return [
            'id' => $booking->getKey(),
            'clientId' => $booking->client_id,
            'clientName' => $booking->client_name,
            'where' => $booking->booking_where,
            'location' => $booking->location,
            'service' => $booking->service,
            'date' => $booking->booking_date->format('Y-m-d'),
            'hour' => (int) $booking->booking_hour,
            'status' => $booking->status,
            'lotNo' => $booking->lot_no ?? '',
            'contact' => $booking->contact,
            'address' => $booking->address,
            'reason' => $booking->reason ?? '',
            'cancelledBy' => $booking->cancelled_by ?? '',
            'notes' => $booking->notes ?? '',
            'animals' => $booking->animals ?? [],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $currentAnimals
     * @param  array<int, array<string, mixed>>  $nextAnimals
     */
    private function validateAnimalTransitions(
        array $currentAnimals,
        array $nextAnimals,
        string $bookingStatus,
    ): void {
        $currentById = collect($currentAnimals)->keyBy('id');

        foreach ($nextAnimals as $index => $nextAnimal) {
            $id = $nextAnimal['id'] ?? null;
            $currentAnimal = $id ? $currentById->get($id) : null;
            $nextStatus = $this->normalizedAnimalStatus($nextAnimal['status'] ?? '');

            if (! $currentAnimal) {
                if ($nextStatus !== '') {
                    throw ValidationException::withMessages([
                        "animals.{$index}.id" => 'Animal is not included in this booking.',
                    ]);
                }

                continue;
            }

            $currentStatus = $this->normalizedAnimalStatus($currentAnimal['status'] ?? 'pending');
            if ($nextStatus === '' || $nextStatus === $currentStatus) {
                continue;
            }

            if ($nextStatus === 'completed' && $bookingStatus !== 'Approved') {
                throw ValidationException::withMessages([
                    "animals.{$index}.status" => 'Animals can only be completed after the booking is approved.',
                ]);
            }

            $allowed = ($currentStatus === 'pending' && in_array($nextStatus, ['approved', 'rejected'], true))
                || ($currentStatus === 'approved' && $nextStatus === 'completed');

            if (! $allowed) {
                throw ValidationException::withMessages([
                    "animals.{$index}.status" => 'Animals can only move from pending to approved or rejected, then from approved to completed.',
                ]);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $currentAnimals
     * @param  array<int, array<string, mixed>>  $incomingAnimals
     * @return array<int, array<string, mixed>>
     */
    private function mergeAnimals(array $currentAnimals, array $incomingAnimals): array
    {
        $currentById = collect($currentAnimals)->keyBy('id');
        $merged = [];

        foreach ($incomingAnimals as $index => $animal) {
            $current = $currentById->get($animal['id']);
            if (! $current) {
                throw ValidationException::withMessages([
                    "animals.{$index}.id" => 'Animal is not included in this booking.',
                ]);
            }

            $merged[$animal['id']] = array_merge($current, $animal);
        }

        foreach ($currentAnimals as $animal) {
            $id = $animal['id'] ?? null;
            if ($id && ! isset($merged[$id])) {
                $merged[$id] = $animal;
            }
        }

        return array_values($merged);
    }

    /**
     * @param  array<int, array<string, mixed>>  $currentAnimals
     * @param  array<int, array<string, mixed>>  $nextAnimals
     * @return array<int, array<string, mixed>>
     */
    private function recordAnimalCompletions(Booking $booking, array $currentAnimals, array $nextAnimals): array
    {
        $currentById = collect($currentAnimals)->keyBy('id');
        $completedBy = auth()->user()?->name ?? 'Veterinary Office';
        $recordName = match (strtolower(trim($booking->service))) {
            'vaccination' => 'Anti-rabies vaccine',
            'deworming' => 'Deworming',
            'castration' => 'Castration',
            default => $booking->service,
        };
        $recordList = match (strtolower(trim($booking->service))) {
            'vaccination' => 'vaccines',
            'deworming' => 'dewormings',
            'castration' => 'castrations',
            default => null,
        };

        foreach ($nextAnimals as &$animal) {
            if ($this->normalizedAnimalStatus($animal['status'] ?? '') !== 'completed') {
                continue;
            }

            $previous = $currentById->get($animal['id']);
            if ($this->normalizedAnimalStatus($previous['status'] ?? '') === 'completed') {
                continue;
            }

            $animal['completedAt'] = now()->toIso8601String();
            $animal['completedBy'] = $completedBy;
            if ($recordList) {
                $records = $animal[$recordList] ?? [];
                $records[] = [
                    'id' => $booking->id.':'.$animal['id'],
                    'name' => $recordName,
                    'dateGiven' => $booking->booking_date->toDateString(),
                    'nextDue' => null,
                    'batchNo' => $booking->lot_no ?? '',
                    'givenBy' => $completedBy,
                ];
                $animal[$recordList] = $records;
            }
        }
        unset($animal);

        return $nextAnimals;
    }

    private function normalizedAnimalStatus(string $status): string
    {
        $status = strtolower(trim($status));

        return $status === 'pending approval' ? 'pending' : $status;
    }

    private function serviceAlwaysUsesMedicine(string $service): bool
    {
        return in_array(strtolower(trim($service)), [
            'vaccination',
            'deworming',
            'castration',
        ], true);
    }

    private function serviceHasOptionalMedicine(string $service): bool
    {
        return in_array(strtolower(trim($service)), [
            'check-up',
            'livestock health',
        ], true);
    }
}
