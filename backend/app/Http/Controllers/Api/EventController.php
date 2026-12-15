<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\AnimalService;
use App\Models\EventRegistration;
use App\Models\FieldEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    private const TYPES = ['Vaccination', 'Deworming', 'Castration'];

    private const MEDICINES = [
        'Vaccination' => ['Anti-rabies vaccine', 'Distemper vaccine'],
        'Deworming' => ['Dewormer', 'Ivermectin'],
        'Castration' => ['Anesthesia', 'Ketamine', 'Tiletamine-zolazepam', 'Lidocaine'],
    ];

    private const LOT_TYPES = [
        'Vaccination' => 'Vaccine',
        'Deworming' => 'Deworming',
        'Castration' => 'Anesthesia',
    ];

    public function index(Request $request): JsonResponse
    {
        $this->authorizePermission($request, 'events.view');

        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:200'],
            'status' => ['sometimes', Rule::in(['Pending', 'Published', 'Completed'])],
            'type' => ['sometimes', Rule::in(self::TYPES)],
        ]);

        $query = FieldEvent::query()->with([
            'registrations.client',
            'registrations.animals.services',
        ]);

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (isset($validated['type'])) {
            $query->where('type', $validated['type']);
        }
        if (! empty($validated['q'])) {
            $term = '%'.addcslashes($validated['q'], '\\%_').'%';
            $query->where(function (Builder $query) use ($term): void {
                $query->where('name', 'like', $term)
                    ->orWhere('type', 'like', $term)
                    ->orWhere('location', 'like', $term)
                    ->orWhere('veterinarian', 'like', $term)
                    ->orWhere('medicine', 'like', $term)
                    ->orWhere('lot_no', 'like', $term)
                    ->orWhereHas('registrations.client', fn (Builder $clientQuery) => $clientQuery->where('name', 'like', $term))
                    ->orWhereHas('registrations.animals', fn (Builder $animalQuery) => $animalQuery
                        ->where('animals.name', 'like', $term)
                        ->orWhere('animals.id', 'like', $term));
            });
        }

        $events = $query->orderBy('event_date')->get()
            ->map(fn (FieldEvent $event): array => $this->eventPayload($event));

        return response()->json(['data' => $events]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizePermission($request, 'events.create');
        $validated = $this->validateEvent($request);

        $event = DB::transaction(function () use ($validated): FieldEvent {
            do {
                $id = sprintf('EV-%s-%s', now()->format('Y'), strtoupper(Str::random(8)));
            } while (FieldEvent::query()->whereKey($id)->exists());

            return FieldEvent::query()->create($this->eventAttributes($validated + ['barangay' => '']) + [
                'id' => $id,
                'status' => 'Pending',
            ]);
        });

        return response()->json(['data' => $this->eventPayload($event->load('registrations.client', 'registrations.animals.services'))], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $this->authorizePermission($request, 'events.create');

        $event = DB::transaction(function () use ($request, $id): FieldEvent {
            $event = FieldEvent::query()->lockForUpdate()->findOrFail($id);
            abort_unless($event->status === 'Pending', 409, 'Only Pending events can be edited.');

            $validated = $this->validateEvent($request, $event);
            $attributes = $this->eventAttributes($validated);

            if (isset($attributes['max_registrants'])) {
                $activeRegistrations = $event->registrations()
                    ->whereNotIn('status', ['Rejected', 'Cancelled'])
                    ->count();
                abort_if(
                    $attributes['max_registrants'] < $activeRegistrations,
                    409,
                    'Maximum registrants cannot be lower than the current registrations.'
                );
            }

            $event->update($attributes);

            return $event->fresh()->load('registrations.client', 'registrations.animals.services');
        });

        return response()->json(['data' => $this->eventPayload($event)]);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $this->authorizePermission($request, 'events.manage');
        $validated = $request->validate([
            'status' => ['required', Rule::in(['Pending', 'Published', 'Completed'])],
        ]);

        $event = DB::transaction(function () use ($id, $validated): FieldEvent {
            $event = FieldEvent::query()->lockForUpdate()->findOrFail($id);
            $nextStatus = $validated['status'];

            if ($event->status === 'Pending' && $nextStatus === 'Published') {
                $event->update(['status' => 'Published']);
            } elseif ($event->status === 'Published' && $nextStatus === 'Completed') {
                $this->endEvent($event);
            } else {
                abort(409, 'Events can only transition from Pending to Published, then Published to Completed.');
            }

            return $event->fresh()->load('registrations.client', 'registrations.animals.services');
        });

        return response()->json(['data' => $this->eventPayload($event)]);
    }

    public function updateRegistration(Request $request, string $eventId, string $registrationId): JsonResponse
    {
        $this->authorizePermission($request, 'events.manage');
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(['Approved', 'Rejected'])],
            'reason' => ['required_if:status,Rejected', 'nullable', 'string', 'max:200'],
            'animalId' => ['required_with:animalStatus', 'string', 'max:32'],
            'animalStatus' => ['sometimes', Rule::in(['Approved', 'Rejected', 'Completed'])],
            'animalReason' => ['required_if:animalStatus,Rejected', 'nullable', 'string', 'max:200'],
            'completeAll' => ['sometimes', 'boolean'],
        ]);

        $hasStatus = array_key_exists('status', $validated);
        $hasAnimalStatus = array_key_exists('animalStatus', $validated);
        $completeAll = ($validated['completeAll'] ?? false) === true;
        if ((int) $hasStatus + (int) $hasAnimalStatus + (int) $completeAll !== 1) {
            throw ValidationException::withMessages([
                'action' => ['Choose exactly one registration or animal action.'],
            ]);
        }

        $event = DB::transaction(function () use ($eventId, $registrationId, $validated, $hasStatus, $hasAnimalStatus, $completeAll): FieldEvent {
            $event = FieldEvent::query()->lockForUpdate()->findOrFail($eventId);
            abort_unless($event->status === 'Published', 409, 'Registrations can only be managed while the event is Published.');

            $registration = EventRegistration::query()
                ->where('event_id', $event->id)
                ->whereKey($registrationId)
                ->lockForUpdate()
                ->firstOrFail()
                ->load('animals');

            if ($hasStatus) {
                $this->updateRegistrationStatus($registration, $validated['status'], $validated['reason'] ?? null);
            } elseif ($hasAnimalStatus) {
                $this->updateAnimalStatus(
                    $event,
                    $registration,
                    $validated['animalId'],
                    $validated['animalStatus'],
                    $validated['animalReason'] ?? null
                );
            } elseif ($completeAll) {
                $this->completeRegistration($event, $registration);
            }

            return $event->fresh()->load('registrations.client', 'registrations.animals.services');
        });

        return response()->json(['data' => $this->eventPayload($event)]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorizePermission($request, 'events.manage');

        DB::transaction(function () use ($id): void {
            $event = FieldEvent::query()->lockForUpdate()->findOrFail($id);
            abort_unless($event->status === 'Pending', 409, 'Only Pending events can be deleted.');
            $event->delete();
        });

        return response()->json(['ok' => true]);
    }

    public function lookupRegistration(Request $request, string $identifier): JsonResponse
    {
        $this->authorizePermission($request, 'events.verify');
        $normalized = strtoupper(trim($identifier));

        $registrations = EventRegistration::query()
            ->with(['event', 'client', 'animals.services'])
            ->where(function (Builder $query) use ($normalized): void {
                $query->where('client_id', $normalized)
                    ->orWhereHas('animals', fn (Builder $animalQuery) => $animalQuery->where('animals.id', $normalized));
            })
            ->get()
            ->map(fn (EventRegistration $registration): array => $this->registrationLookupPayload($registration));

        return response()->json(['data' => $registrations]);
    }

    private function authorizePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasEventPermission($permission), 403, 'You are not authorized to perform this event action.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEvent(Request $request, ?FieldEvent $event = null): array
    {
        $required = $event === null ? 'required' : 'sometimes';
        $type = $request->input('type', $event?->type ?? 'Vaccination');
        $medicines = self::MEDICINES[$type] ?? [];
        $validated = $request->validate([
            'name' => [$required, 'string', 'max:191'],
            'type' => [$required, Rule::in(self::TYPES)],
            'date' => [$required, 'date_format:Y-m-d', 'after_or_equal:today'],
            'startTime' => [$required, 'date_format:H:i'],
            'endTime' => [$required, 'date_format:H:i'],
            'location' => [$required, 'string', 'max:191'],
            'barangay' => ['sometimes', 'nullable', 'string', 'max:100'],
            'maxRegistrants' => [$required, 'integer', 'min:1'],
            'veterinarian' => [$required, 'string', 'max:191'],
            'medicine' => [$required, Rule::in($medicines)],
            'lotNo' => [$required, 'string', 'max:100'],
        ]);

        $effectiveType = $validated['type'] ?? $event?->type;
        $effectiveMedicine = $validated['medicine'] ?? $event?->medicine;
        if ($effectiveType !== null && ! in_array($effectiveMedicine, self::MEDICINES[$effectiveType] ?? [], true)) {
            throw ValidationException::withMessages([
                'medicine' => ['Choose a medicine that matches the event type.'],
            ]);
        }

        $startTime = $validated['startTime'] ?? substr((string) $event?->start_time, 0, 5);
        $endTime = $validated['endTime'] ?? substr((string) $event?->end_time, 0, 5);
        if ($startTime !== '' && $endTime !== '' && $endTime <= $startTime) {
            throw ValidationException::withMessages([
                'endTime' => ['End time must be later than start time.'],
            ]);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function eventAttributes(array $validated): array
    {
        $attributes = [];
        foreach ([
            'name' => 'name',
            'type' => 'type',
            'date' => 'event_date',
            'startTime' => 'start_time',
            'endTime' => 'end_time',
            'location' => 'location',
            'barangay' => 'barangay',
            'maxRegistrants' => 'max_registrants',
            'veterinarian' => 'veterinarian',
            'medicine' => 'medicine',
            'lotNo' => 'lot_no',
        ] as $input => $column) {
            if (! array_key_exists($input, $validated)) {
                continue;
            }

            $attributes[$column] = in_array($input, ['startTime', 'endTime'], true)
                ? $validated[$input].':00'
                : $validated[$input];
        }

        if (isset($validated['type'])) {
            $attributes['program'] = match ($validated['type']) {
                'Deworming' => 'livestock',
                'Castration' => 'castration',
                default => 'vaccination',
            };
            $attributes['lot_type'] = self::LOT_TYPES[$validated['type']];
        }

        if (isset($attributes['name'])) {
            $attributes['name'] = trim($attributes['name']);
        }
        if (isset($attributes['location'])) {
            $attributes['location'] = trim($attributes['location']);
        }
        if (isset($attributes['veterinarian'])) {
            $attributes['veterinarian'] = trim($attributes['veterinarian']);
        }
        if (isset($attributes['lot_no'])) {
            $attributes['lot_no'] = trim($attributes['lot_no']);
        }

        return $attributes;
    }

    private function endEvent(FieldEvent $event): void
    {
        $registrations = $event->registrations()->with('animals')->lockForUpdate()->get();
        foreach ($registrations as $registration) {
            if (! in_array($registration->status, ['Pending', 'Approved'], true)) {
                continue;
            }

            $hasCompletedAnimal = $registration->animals->contains(
                fn (Animal $animal): bool => $animal->pivot->status === 'Completed'
            );
            if ($hasCompletedAnimal) {
                $registration->update(['status' => 'Completed']);
            } elseif ($registration->status === 'Approved') {
                $registration->update([
                    'status' => 'Cancelled',
                    'reason' => 'Did not show up.',
                ]);
            } else {
                $registration->update([
                    'status' => 'Rejected',
                    'reason' => 'The event ended before approval.',
                ]);
            }
        }

        $event->update(['status' => 'Completed']);
    }

    private function updateRegistrationStatus(EventRegistration $registration, string $status, ?string $reason): void
    {
        if ($status === 'Approved') {
            abort_unless($registration->status === 'Pending', 409, 'Only Pending registrations can be approved.');
            abort_if(
                $registration->animals->isNotEmpty()
                    && $registration->animals->every(fn (Animal $animal): bool => $animal->pivot->status === 'Rejected'),
                409,
                'All animals are rejected. Reject this registration instead.'
            );
            $registration->update(['status' => 'Approved', 'reason' => null]);

            return;
        }

        abort_unless(in_array($registration->status, ['Pending', 'Approved'], true), 409, 'This registration can no longer be rejected.');
        abort_if(
            $registration->animals->contains(fn (Animal $animal): bool => $animal->pivot->status === 'Completed'),
            409,
            'A registration with a completed animal cannot be rejected.'
        );
        $registration->update(['status' => 'Rejected', 'reason' => trim((string) $reason)]);
    }

    private function updateAnimalStatus(
        FieldEvent $event,
        EventRegistration $registration,
        string $animalId,
        string $status,
        ?string $reason
    ): void {
        $animal = $registration->animals->firstWhere('id', $animalId);
        abort_if($animal === null, 404, 'Animal is not part of this registration.');
        abort_unless(in_array($registration->status, ['Pending', 'Approved'], true), 409, 'This registration is no longer active.');

        if ($status === 'Completed') {
            abort_unless($animal->pivot->status === 'Approved', 409, 'Only approved animals can be marked completed.');
            $this->completeAnimal($event, $registration, $animal);
        } else {
            abort_unless($animal->pivot->status === 'Pending', 409, 'Only Pending animals can be reviewed.');
            $registration->animals()->updateExistingPivot($animalId, [
                'status' => $status,
                'reason' => $status === 'Rejected' ? trim((string) $reason) : null,
            ]);
        }

        $registration->load('animals');
        if (
            $registration->status === 'Pending'
            && $registration->animals->every(fn (Animal $item): bool => $item->pivot->status !== 'Pending')
            && $registration->animals->contains(fn (Animal $item): bool => $item->pivot->status === 'Approved')
        ) {
            $registration->update(['status' => 'Approved']);
        }

        $this->completeRegistrationIfResolved($registration);
    }

    private function completeRegistration(FieldEvent $event, EventRegistration $registration): void
    {
        abort_unless($registration->status === 'Approved', 409, 'Approve the registration before marking it completed.');

        foreach ($registration->animals as $animal) {
            if (! in_array($animal->pivot->status, ['Rejected', 'Completed'], true)) {
                $this->completeAnimal($event, $registration, $animal);
            }
        }

        $registration->load('animals');
        $registration->update(['status' => 'Completed']);
    }

    private function completeAnimal(FieldEvent $event, EventRegistration $registration, Animal $animal): void
    {
        $registration->animals()->updateExistingPivot($animal->id, [
            'status' => 'Completed',
            'reason' => null,
            'completed_at' => now(),
        ]);

        $kind = match ($event->type) {
            'Vaccination' => 'vaccination',
            'Deworming' => 'deworming',
            'Castration' => 'castration',
        };
        AnimalService::query()->firstOrCreate(
            ['event_id' => $event->id, 'animal_id' => $animal->id],
            [
                'id' => sprintf('AS-%s-%s', now()->format('Y'), strtoupper(Str::random(8))),
                'registration_id' => $registration->id,
                'kind' => $kind,
                'service_name' => $event->medicine,
                'date_given' => $event->event_date,
                'batch_no' => $event->lot_no,
                'given_by' => $event->veterinarian,
            ]
        );
    }

    private function completeRegistrationIfResolved(EventRegistration $registration): void
    {
        $registration->load('animals');
        if (
            $registration->animals->isNotEmpty()
            && $registration->animals->every(fn (Animal $animal): bool => in_array($animal->pivot->status, ['Completed', 'Rejected'], true))
            && $registration->animals->contains(fn (Animal $animal): bool => $animal->pivot->status === 'Completed')
        ) {
            $registration->update(['status' => 'Completed']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function eventPayload(FieldEvent $event): array
    {
        $event->loadMissing(['registrations.client', 'registrations.animals.services']);
        $registrations = $event->registrations;
        $activeRegistrations = $registrations->reject(
            fn (EventRegistration $registration): bool => in_array($registration->status, ['Rejected', 'Cancelled'], true)
        );
        $servedCount = $registrations->sum(
            fn (EventRegistration $registration): int => $registration->animals
                ->filter(fn (Animal $animal): bool => $animal->pivot->status === 'Completed')
                ->count()
        );

        return [
            'id' => $event->id,
            'name' => $event->name,
            'type' => $event->type,
            'program' => match ($event->type) {
                'Deworming' => 'livestock',
                'Castration' => 'castration',
                default => 'vaccination',
            },
            'date' => $event->event_date?->format('Y-m-d'),
            'startTime' => substr((string) $event->start_time, 0, 5),
            'endTime' => substr((string) $event->end_time, 0, 5),
            'location' => $event->location,
            'barangay' => $event->barangay ?? '',
            'maxRegistrants' => $event->max_registrants,
            'registrationCount' => $activeRegistrations->count(),
            'pendingCount' => $registrations->where('status', 'Pending')->count(),
            'isFull' => $activeRegistrations->count() >= $event->max_registrants,
            'veterinarian' => $event->veterinarian,
            'medicine' => $event->medicine,
            'lotNo' => $event->lot_no,
            'lotType' => self::LOT_TYPES[$event->type],
            'status' => $event->status,
            'servedCount' => $servedCount,
            'registrations' => $registrations
                ->map(fn (EventRegistration $registration): array => $this->registrationPayload($registration))
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationPayload(EventRegistration $registration): array
    {
        $client = $registration->client;

        return [
            'id' => $registration->id,
            'clientId' => $registration->client_id,
            'clientName' => $client?->name ?? 'Unknown client',
            'contact' => $client?->contact ?? '',
            'address' => $client?->address ?? '',
            'barangay' => $client?->barangay ?? '',
            'gender' => $client?->gender ?? '',
            'registeredAt' => $registration->created_at?->toDateString(),
            'status' => $registration->status,
            'reason' => $registration->reason ?? '',
            'animals' => $registration->animals
                ->map(fn (Animal $animal): array => $this->animalPayload($animal))
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function animalPayload(Animal $animal): array
    {
        $pivot = $animal->pivot;

        return [
            'id' => $animal->id,
            'name' => $animal->name,
            'category' => strtolower($animal->animal_group),
            'species' => $animal->type,
            'breed' => $animal->breed ?? '',
            'sex' => $animal->sex ?? '',
            'color' => '',
            'healthStatus' => $animal->status === 'Active' ? 'Alive' : $animal->status,
            'dob' => $animal->birth_date?->format('Y-m-d'),
            'status' => $pivot->status,
            'reason' => $pivot->reason ?? '',
            'vaccines' => $this->serviceHistory($animal, 'vaccination'),
            'dewormings' => $this->serviceHistory($animal, 'deworming'),
            'castrations' => $this->serviceHistory($animal, 'castration'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serviceHistory(Animal $animal, string $kind): array
    {
        return $animal->services
            ->where('kind', $kind)
            ->sortByDesc('date_given')
            ->map(fn (AnimalService $service): array => [
                'id' => $service->id,
                'name' => $service->service_name,
                'dateGiven' => $service->date_given?->format('Y-m-d'),
                'nextDue' => $service->next_due?->format('Y-m-d'),
                'batchNo' => $service->batch_no,
                'givenBy' => $service->given_by,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationLookupPayload(EventRegistration $registration): array
    {
        $event = $registration->event;

        return [
            'id' => $registration->id,
            'clientId' => $registration->client_id,
            'clientName' => $registration->client?->name ?? 'Unknown client',
            'status' => $registration->status,
            'reason' => $registration->reason ?? '',
            'animals' => $registration->animals
                ->map(fn (Animal $animal): array => $this->animalPayload($animal))
                ->values(),
            'event' => [
                'id' => $event?->id,
                'name' => $event?->name,
                'type' => $event?->type,
                'date' => $event?->event_date?->format('Y-m-d'),
                'startTime' => substr((string) $event?->start_time, 0, 5),
                'endTime' => substr((string) $event?->end_time, 0, 5),
                'location' => $event?->location,
                'status' => $event?->status,
            ],
        ];
    }
}
