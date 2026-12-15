<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\ClientRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClientRecordController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:200'],
            'barangay' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive'])],
        ]);

        $query = ClientRecord::query()->with('animals.services');

        if (isset($validated['barangay'])) {
            $query->where('barangay', $validated['barangay']);
        }
        if (($validated['status'] ?? null) === 'active') {
            $query->where('status', 'Active');
        } elseif (($validated['status'] ?? null) === 'inactive') {
            $query->where('status', '!=', 'Active');
        }
        if (! empty($validated['q'])) {
            $term = '%'.addcslashes($validated['q'], '\\%_').'%';
            $query->where(function ($query) use ($term): void {
                $query->where('id', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('contact', 'like', $term)
                    ->orWhere('barangay', 'like', $term)
                    ->orWhere('address', 'like', $term)
                    ->orWhereHas('animals', function ($query) use ($term): void {
                        $query->where('id', 'like', $term)
                            ->orWhere('name', 'like', $term)
                            ->orWhere('type', 'like', $term)
                            ->orWhere('breed', 'like', $term);
                    });
            });
        }

        return response()->json([
            'data' => $query->orderBy('name')->get()->map(fn (ClientRecord $client): array => $this->clientPayload($client)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'gender' => ['nullable', 'string', Rule::in(['M', 'F'])],
            'contact' => ['nullable', 'string', 'max:50'],
            'dob' => ['nullable', 'date_format:Y-m-d'],
            'barangay' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $client = DB::transaction(function () use ($validated): ClientRecord {
            do {
                $id = sprintf('CL-%s-%s', now()->format('Y'), strtoupper(Str::random(8)));
            } while (ClientRecord::query()->whereKey($id)->exists());

            $client = ClientRecord::query()->create([
                'id' => $id,
                'name' => trim($validated['name']),
                'contact' => $validated['contact'] ?? null,
                'address' => $validated['address'] ?? $validated['barangay'].', Tagum City, Davao del Norte',
                'barangay' => $validated['barangay'],
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['dob'] ?? null,
                'status' => ($validated['active'] ?? true) ? 'Active' : 'Inactive',
            ]);

            return $client->load('animals.services');
        });

        return response()->json(['data' => $this->clientPayload($client)], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $client = ClientRecord::query()->whereKey($id)->firstOrFail();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:191'],
            'gender' => ['sometimes', 'nullable', 'string', Rule::in(['M', 'F'])],
            'contact' => ['sometimes', 'nullable', 'string', 'max:50'],
            'dob' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'barangay' => ['sometimes', 'required', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $fields = [];
        foreach (['name', 'contact', 'address', 'barangay', 'gender'] as $field) {
            if (array_key_exists($field, $validated)) {
                $fields[$field] = $field === 'name' ? trim($validated[$field]) : $validated[$field];
            }
        }
        if (array_key_exists('dob', $validated)) {
            $fields['date_of_birth'] = $validated['dob'];
        }
        if (array_key_exists('active', $validated)) {
            $fields['status'] = $validated['active'] ? 'Active' : 'Inactive';
        }

        $client->update($fields);

        return response()->json(['data' => $this->clientPayload($client->load('animals.services'))]);
    }

    public function lookup(string $id): JsonResponse
    {
        $client = ClientRecord::query()
            ->with('animals.services')
            ->whereKey($id)
            ->orWhereHas('animals', fn ($query) => $query->whereKey($id))
            ->firstOrFail();

        return response()->json(['data' => $this->clientPayload($client)]);
    }

    private function clientPayload(ClientRecord $client): array
    {
        $animals = $client->animals;
        $pets = $animals->where('animal_group', 'pet')->values()->map(fn (Animal $animal): array => [
            'id' => $animal->id,
            'name' => $animal->name,
            'category' => 'pet',
            'species' => $animal->type,
            'breed' => $animal->breed,
            'sex' => $animal->sex,
            'dob' => $animal->birth_date?->toDateString(),
            'status' => $animal->status,
            'vaccines' => $this->serviceHistory($animal, 'vaccination'),
            'dewormings' => $this->serviceHistory($animal, 'deworming'),
            'castrations' => $this->serviceHistory($animal, 'castration'),
        ]);
        $livestock = $animals->where('animal_group', 'livestock')->values()->map(fn (Animal $animal): array => [
            'id' => $animal->id,
            'tag' => $animal->id,
            'category' => 'livestock',
            'species' => $animal->type,
            'breed' => $animal->breed,
            'sex' => $animal->sex,
            'dob' => $animal->birth_date?->toDateString(),
            'headCount' => 1,
            'status' => $animal->status,
            'vaccines' => $this->serviceHistory($animal, 'vaccination'),
            'dewormings' => $this->serviceHistory($animal, 'deworming'),
            'castrations' => $this->serviceHistory($animal, 'castration'),
        ]);

        return [
            'id' => $client->id,
            'name' => $client->name,
            'gender' => $client->gender,
            'contact' => $client->contact ?? '',
            'barangay' => $client->barangay,
            'address' => $client->address ?? '',
            'dob' => $client->date_of_birth?->toDateString(),
            'active' => $client->status === 'Active',
            'registeredAt' => $client->created_at?->toDateString(),
            'pets' => $pets,
            'livestock' => $livestock,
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
            ->map(fn ($service): array => [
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
}
