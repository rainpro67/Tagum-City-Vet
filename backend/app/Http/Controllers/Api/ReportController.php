<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnimalService;
use App\Models\Booking;
use App\Models\ClientRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private const TYPES = ['vaccination', 'castration', 'livestock'];

    public function index(Request $request, string $type): JsonResponse
    {
        abort_unless(in_array($type, self::TYPES, true), 404, 'Unknown report type.');

        $toRules = ['sometimes', 'date_format:Y-m-d'];
        if ($request->filled('from')) {
            $toRules[] = 'after_or_equal:from';
        }

        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:200'],
            'barangay' => ['sometimes', 'string', 'max:100'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => $toRules,
            'event' => ['sometimes', 'string', 'max:200'],
            'staff' => ['sometimes', 'string', 'max:200'],
            'lotNo' => ['sometimes', 'string', 'max:100'],
        ]);

        $bookings = Booking::query()
            ->whereNotNull('animals')
            ->get()
            ->filter(fn (Booking $booking): bool => $this->reportTypeFor($booking) === $type);

        $clientIds = $bookings->pluck('client_id')->filter()->unique()->values();
        $clients = ClientRecord::query()->whereIn('id', $clientIds)->get()->keyBy('id');
        $rows = $bookings->flatMap(function (Booking $booking) use ($clients): array {
            $client = $clients->get($booking->client_id);

            return collect($booking->animals ?? [])
                ->filter(fn (array $animal): bool => strtolower((string) ($animal['status'] ?? '')) === 'completed')
                ->map(fn (array $animal): array => $this->reportRow($booking, $animal, $client))
                ->all();
        });
        $eventRows = AnimalService::query()
            ->with(['animal.client', 'event', 'registration.client'])
            ->whereNotNull('event_id')
            ->get()
            ->filter(fn (AnimalService $service): bool => $this->reportTypeForEvent($service) === $type)
            ->map(fn (AnimalService $service): array => $this->eventReportRow($service));
        $rows = $rows->concat($eventRows);

        $query = strtolower(trim($validated['q'] ?? ''));
        $rows = $rows->filter(function (array $row) use ($validated, $query): bool {
            if (isset($validated['barangay']) && $row['barangay'] !== $validated['barangay']) {
                return false;
            }
            if (isset($validated['from']) && $row['date'] < $validated['from']) {
                return false;
            }
            if (isset($validated['to']) && $row['date'] > $validated['to']) {
                return false;
            }
            if (isset($validated['event']) && stripos($row['event'] ?? '', $validated['event']) === false) {
                return false;
            }
            if (isset($validated['staff']) && stripos($row['staff'] ?? $row['vaccinator'] ?? '', $validated['staff']) === false) {
                return false;
            }
            if (isset($validated['lotNo']) && stripos($row['lotNo'] ?? '', $validated['lotNo']) === false) {
                return false;
            }
            if ($query !== '') {
                $searchable = strtolower(implode(' ', array_filter([
                    $row['client'] ?? '',
                    $row['barangay'] ?? '',
                    $row['purok'] ?? '',
                    $row['event'] ?? '',
                    $row['lotNo'] ?? '',
                    $row['drugs'] ?? '',
                    $row['pet']['name'] ?? '',
                    $row['pet']['breed'] ?? '',
                    $row['pet']['species'] ?? '',
                    $row['remarks'] ?? '',
                ])));

                if (! str_contains($searchable, $query)) {
                    return false;
                }
            }

            return true;
        })->sortByDesc('date')->values();

        return response()->json(['data' => $rows]);
    }

    private function reportTypeFor(Booking $booking): ?string
    {
        return match (strtolower(trim($booking->service))) {
            'vaccination' => 'vaccination',
            'castration' => 'castration',
            'deworming', 'livestock health' => 'livestock',
            default => null,
        };
    }

    private function reportTypeForEvent(AnimalService $service): ?string
    {
        return match ($service->event?->type) {
            'Vaccination' => 'vaccination',
            'Castration' => 'castration',
            'Deworming' => 'livestock',
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function eventReportRow(AnimalService $service): array
    {
        $animal = $service->animal;
        $client = $service->registration?->client ?? $animal?->client;
        $birthDate = $animal?->birth_date;
        $age = '';
        if ($birthDate !== null) {
            $months = max(1, (int) $birthDate->diffInMonths($service->date_given));
            $age = $months < 12
                ? $months.' mos'
                : (int) floor($months / 12).($months < 24 ? ' yr' : ' yrs');
        }

        $row = [
            'id' => sprintf('RPT-EV-%s-%s', $service->event_id, $service->animal_id),
            'sourceEventId' => $service->event_id,
            'sourceAnimalId' => $service->animal_id,
            'date' => $service->date_given?->format('Y-m-d'),
            'clientId' => $client?->id,
            'client' => $client?->name ?? 'Unknown client',
            'sex' => $client?->gender ?? '',
            'contact' => $client?->contact ?? '',
            'purok' => $client?->purok ?? '',
            'barangay' => $client?->barangay ?? '',
            'pet' => [
                'name' => $animal?->name ?? 'Animal',
                'species' => $animal?->type ?? '',
                'breed' => $animal?->breed ?? '',
                'sex' => $animal?->sex ?? '',
                'age' => $age,
            ],
            'event' => $service->event?->name ?? '',
            'source' => 'Field event',
            'lotNo' => $service->batch_no,
            'expiryDate' => '',
            'vaccinator' => $service->given_by,
            'technician' => '',
            'reason' => '',
            'staff' => $service->given_by,
            'remarks' => $service->service_name,
            'drugs' => $service->service_name,
            'counts' => [],
        ];

        if ($this->reportTypeForEvent($service) === 'livestock') {
            $species = $animal?->type ?: 'Other';
            $row['counts'] = [$species => 1];
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $animal
     * @return array<string, mixed>
     */
    private function reportRow(Booking $booking, array $animal, ?ClientRecord $client): array
    {
        $pet = [
            'name' => $animal['name'] ?? $animal['species'] ?? 'Animal',
            'species' => $animal['species'] ?? '',
            'breed' => $animal['breed'] ?? '',
            'sex' => $animal['sex'] ?? '',
            'age' => $animal['age'] ?? '',
        ];
        $row = [
            'id' => sprintf('RPT-%s-%s-%s', strtoupper(substr($this->reportTypeFor($booking) ?? 'other', 0, 3)), $booking->id, $animal['id'] ?? 'animal'),
            'sourceBookingId' => $booking->id,
            'sourceAnimalId' => $animal['id'] ?? '',
            'date' => $booking->booking_date->toDateString(),
            'clientId' => $booking->client_id,
            'client' => $booking->client_name,
            'sex' => $client?->gender ?? '',
            'contact' => $booking->contact ?? '',
            'purok' => '',
            'barangay' => $client?->barangay ?? '',
            'pet' => $pet,
            'event' => $booking->service,
            'source' => 'Client booking',
            'lotNo' => $booking->lot_no ?? '',
            'expiryDate' => '',
            'vaccinator' => $animal['completedBy'] ?? 'Veterinary Office',
            'technician' => '',
            'reason' => '',
            'staff' => $animal['completedBy'] ?? 'Veterinary Office',
            'remarks' => $booking->service,
            'drugs' => $booking->service,
            'counts' => [],
        ];

        if ($this->reportTypeFor($booking) === 'livestock') {
            $species = $pet['species'] ?: 'Other';
            $row['counts'] = [$species => (int) ($animal['headCount'] ?? 1)];
        }

        return $row;
    }
}
