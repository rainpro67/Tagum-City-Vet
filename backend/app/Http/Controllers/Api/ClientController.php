<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Client;
use App\Models\Incident;
use App\Models\ServiceRecord;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ClientController extends Controller
{
    /**
     * List clients with pet/livestock counts, status, and optional pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Client::with(['animals', 'serviceRecords']);

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('client_code', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('barangay', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhere('contact', 'like', $like);
            });
        }

        $total = (clone $query)->count();
        $perPage = $request->filled('per_page') ? max(1, min((int) $request->input('per_page'), 200)) : null;
        $page = max(1, (int) $request->input('page', 1));

        $ordered = $query->orderBy('client_code')->orderBy('name');

        if ($perPage !== null) {
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min($page, $lastPage);
            $items = $ordered->forPage($page, $perPage)->get();
        } else {
            $lastPage = 1;
            $page = 1;
            $items = $ordered->get();
        }

        $clients = $items->map(function (Client $client) {
            $pets = $client->animals->where('category', 'pet')->where('approval_status', 'approved')->values();
            $livestock = $client->animals->where('category', 'livestock')->where('approval_status', 'approved')->values();
            $pending = $client->animals->where('approval_status', 'pending')->values();

            return [
                ...$client->toArray(),
                'status' => $this->resolveClientStatus($client),
                'pets_count' => $pets->count(),
                'livestock_count' => $livestock->count(),
                'livestock_heads' => (int) $livestock->sum('head_count'),
                'pending_count' => $pending->count(),
                'records_count' => $client->serviceRecords->count(),
            ];
        });

        $from = $total > 0 ? (($page - 1) * ($perPage ?? $total)) + 1 : 0;
        $to = $total > 0 ? $from + $clients->count() - 1 : 0;

        return response()->json([
            'data' => $clients,
            'meta' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage ?? $total,
                'total' => $total,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    /**
     * Show a single client with full animals, clinical records, booking history, and next IDs.
     */
    public function show(Client $client): JsonResponse
    {
        $client->load([
            'animals.serviceRecords' => fn ($q) => $q->orderByDesc('service_date'),
            'serviceRecords' => fn ($q) => $q->with('animal:id,name,species,animal_code')->orderByDesc('service_date'),
            'bookings' => fn ($q) => $q->orderByDesc('booking_date'),
        ]);

        $relatedIncidents = Incident::query()
            ->where(function ($q) use ($client) {
                $q->where('contact', $client->contact)
                    ->orWhere('reporter_name', $client->name);
            })
            ->orderByDesc('incident_date')
            ->limit(25)
            ->get();

        $payload = $client->toArray();
        $payload['status'] = $this->resolveClientStatus($client);
        $payload['incidents'] = $relatedIncidents;
        $payload['next_pet_code'] = $this->generateAnimalCode('pet', 'Dog');
        $payload['next_livestock_code'] = $this->generateAnimalCode('livestock', 'Swine');

        return response()->json(['data' => $payload]);
    }

    /**
     * Create a new client record.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:40'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:200'],
            'sex' => ['required', 'in:M,F'],
            'birthday' => ['nullable', 'date'],
            'status' => ['sometimes', 'in:Active,Non-active'],
        ]);

        $year = now()->format('Y');
        $next = ((int) Client::max('id')) + 1;
        do {
            $code = "CL-{$year}-" . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Client::where('client_code', $code)->exists());

        $client = Client::create([
            ...$data,
            'barangay' => $data['barangay'] ?: $this->inferBarangay($data['address']),
            'status' => $data['status'] ?? 'Active',
            'is_banned' => ($data['status'] ?? 'Active') === 'Non-active',
            'client_code' => $code,
            'registered_at' => now()->toDateString(),
        ]);

        AuditLogger::record($request->user(), 'Client Records', 'Added client', $client->name . ' · ' . $client->client_code, 'New client registered');

        return response()->json(['data' => $client->load('animals')], 201);
    }

    /**
     * Update an existing client's contact or profile details.
     */
    public function update(Request $request, Client $client): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'contact' => ['sometimes', 'string', 'max:40'],
            'barangay' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address' => ['sometimes', 'string', 'max:200'],
            'sex' => ['sometimes', 'in:M,F'],
            'birthday' => ['nullable', 'date'],
            'status' => ['sometimes', 'in:Active,Non-active'],
        ]);

        if (isset($data['status'])) {
            $data['is_banned'] = $data['status'] === 'Non-active';
        }
        if (array_key_exists('address', $data) && empty($data['barangay'])) {
            $data['barangay'] = $this->inferBarangay($data['address']) ?: $client->barangay;
        }

        $client->update($data);
        AuditLogger::record($request->user(), 'Client Records', 'Updated client information', $client->name . ' · ' . $client->client_code, 'Client details updated');

        $fresh = $client->fresh('animals');
        $fresh->setAttribute('status', $this->resolveClientStatus($fresh));

        return response()->json(['data' => $fresh]);
    }

    /**
     * Delete a client record.
     */
    public function destroy(Request $request, Client $client): JsonResponse
    {
        $label = $client->name . ' · ' . $client->client_code;
        $client->delete();
        AuditLogger::record($request->user(), 'Client Records', 'Deleted client', $label, 'Client record deleted');

        return response()->json(['ok' => true]);
    }

    /**
     * Register a pet or livestock group under a client, with optional photo upload.
     */
    public function storeAnimal(Request $request, Client $client): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:pet,livestock'],
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', 'string', 'max:60'],
            'breed' => ['nullable', 'string', 'max:80'],
            'sex' => ['required', 'in:M,F'],
            'birthday' => ['nullable', 'date'],
            'age_label' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:80'],
            'head_count' => ['nullable', 'integer', 'min:1'],
            'animal_code' => ['nullable', 'string', 'max:40'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        unset($data['photo']);

        $ageLabel = $data['age_label'] ?? null;
        if (! $ageLabel && ! empty($data['birthday'])) {
            $ageLabel = $this->formatAgeLabel($data['birthday']);
        }

        $animal = $client->animals()->create([
            ...$data,
            'animal_code' => ! empty($data['animal_code'])
                ? $data['animal_code']
                : $this->generateAnimalCode($data['category'], $data['species']),
            'age_label' => $ageLabel,
            'head_count' => $data['head_count'] ?? 1,
            'approval_status' => 'approved',
            'registered_at' => now()->toDateString(),
        ]);

        if ($request->hasFile('photo')) {
            $path = Storage::disk('local')->putFile('animal-photos', $request->file('photo'));
            if ($path) {
                $animal->update([
                    'photo_url' => $path,
                ]);
            }
        }

        AuditLogger::record($request->user(), 'Client Records', 'Added ' . $data['category'], $client->name . ' · ' . $client->client_code, 'Added ' . $animal->name);

        $fresh = $animal->fresh();

        return response()->json(['data' => $fresh], 201);
    }

    /**
     * Serve stored animal photo image safely.
     */
    public function animalPhoto(Animal $animal): Response
    {
        $rawPath = $animal->getRawOriginal('photo_url');
        if (! $rawPath || ! Storage::disk('local')->exists($rawPath)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($rawPath));
    }

    /**
     * Approve a pending animal registration document.
     */
    public function approveAnimal(Request $request, Animal $animal): JsonResponse
    {
        $animal->update(['approval_status' => 'approved', 'rejection_reason' => null]);
        AuditLogger::record($request->user(), 'Client Records', 'Approved animal registration', $animal->name . ' · ' . $animal->animal_code, 'Document approved');

        return response()->json(['data' => $animal]);
    }

    /**
     * Reject a pending animal registration document with reason.
     */
    public function rejectAnimal(Request $request, Animal $animal): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $animal->update(['approval_status' => 'rejected', 'rejection_reason' => $data['reason']]);
        AuditLogger::record($request->user(), 'Client Records', 'Rejected animal registration', $animal->name, $data['reason']);

        return response()->json(['data' => $animal]);
    }

    /**
     * Add a clinical record (vaccination, castration, or deworming/vitamins) for a client's animal.
     */
    public function storeClinicalRecord(Request $request, Client $client): JsonResponse
    {
        $data = $request->validate([
            'animal_id' => ['required', 'exists:animals,id'],
            'program' => ['required', 'in:v,l,c'],
            'service_date' => ['required', 'date'],
            'treatment_type' => ['required', 'string', 'max:80'],
            'vaccine_or_drug' => ['nullable', 'string', 'max:120'],
            'batch_lot_no' => ['nullable', 'string', 'max:64'],
            'next_due_date' => ['nullable', 'date'],
            'handled_by' => ['required', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:160'],
        ]);

        $animal = Animal::where('client_id', $client->id)->findOrFail($data['animal_id']);

        $record = ServiceRecord::create([
            ...$data,
            'client_id' => $client->id,
            'technician' => $data['handled_by'],
            'remarks' => $data['remarks'] ?? 'Done',
        ]);

        if ($data['program'] === 'c') {
            $animal->update(['is_castrated' => true]);
        }

        AuditLogger::record($request->user(), 'Client Records', 'Added clinical record', $client->name . ' · ' . $animal->name, $data['treatment_type']);

        return response()->json(['data' => $record->load('animal')], 201);
    }

    private function resolveClientStatus(Client $client): string
    {
        if ($client->status && in_array($client->status, ['Active', 'Non-active'], true)) {
            return $client->status;
        }

        return $client->is_banned ? 'Non-active' : 'Active';
    }

    private function inferBarangay(?string $address): string
    {
        if (! $address) {
            return 'Apokon';
        }
        $first = trim(explode(',', $address)[0] ?? '');

        return $first !== '' ? $first : 'Apokon';
    }

    private function formatAgeLabel(string $birthday): string
    {
        try {
            $dob = Carbon::parse($birthday);
            if ($dob->isFuture()) {
                return 'Newborn';
            }
            $diff = $dob->diff(now());
            $parts = [];
            if ($diff->y > 0) {
                $parts[] = $diff->y === 1 ? '1 yr' : "{$diff->y} yrs";
            }
            if ($diff->m > 0 || $parts === []) {
                $parts[] = $diff->m === 1 ? '1 mo' : "{$diff->m} mos";
            }

            return implode(', ', $parts);
        } catch (\Throwable) {
            return '—';
        }
    }

    private function generateAnimalCode(string $category, string $species): string
    {
        $year = now()->format('Y');
        $next = ((int) Animal::max('id')) + 1;
        if ($category === 'pet') {
            do {
                $code = "TCV-{$year}-" . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
                $next++;
            } while (Animal::where('animal_code', $code)->exists());

            return $code;
        }

        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $species) ?: 'LV', 0, 2));
        do {
            $code = "{$prefix}-" . (100 + $next);
            $next++;
        } while (Animal::where('animal_code', $code)->exists());

        return $code;
    }
}
