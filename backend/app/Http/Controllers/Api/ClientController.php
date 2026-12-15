<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Client;
use App\Models\ServiceRecord;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    /**
     * List clients with pet/livestock counts and pending animal document counts.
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
                    ->orWhere('contact', 'like', $like);
            });
        }

        $clients = $query->orderBy('name')->get()->map(function (Client $client) {
            $pets = $client->animals->where('category', 'pet')->where('approval_status', 'approved')->values();
            $livestock = $client->animals->where('category', 'livestock')->where('approval_status', 'approved')->values();
            $pending = $client->animals->where('approval_status', 'pending')->values();

            return [
                ...$client->toArray(),
                'pets_count' => $pets->count(),
                'livestock_heads' => (int) $livestock->sum('head_count'),
                'pending_count' => $pending->count(),
                'records_count' => $client->serviceRecords->count(),
            ];
        });

        return response()->json(['data' => $clients]);
    }

    /**
     * Show a single client with full animals, clinical records, and booking history.
     */
    public function show(Client $client): JsonResponse
    {
        $client->load([
            'animals.serviceRecords' => fn ($q) => $q->orderByDesc('service_date'),
            'serviceRecords' => fn ($q) => $q->with('animal:id,name,species,animal_code')->orderByDesc('service_date'),
            'bookings' => fn ($q) => $q->orderByDesc('booking_date'),
        ]);

        return response()->json(['data' => $client]);
    }

    /**
     * Create a new client record (and optional initial animal).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:40'],
            'barangay' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:200'],
            'sex' => ['required', 'in:M,F'],
            'birthday' => ['nullable', 'date'],
        ]);

        $next = ((int) Client::max('id')) + 1;
        $client = Client::create([
            ...$data,
            'client_code' => 'CL-2026-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT),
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
            'barangay' => ['sometimes', 'string', 'max:100'],
            'address' => ['sometimes', 'string', 'max:200'],
            'sex' => ['sometimes', 'in:M,F'],
            'birthday' => ['nullable', 'date'],
        ]);

        $client->update($data);
        AuditLogger::record($request->user(), 'Client Records', 'Updated client information', $client->name . ' · ' . $client->client_code, 'Client details updated');

        return response()->json(['data' => $client->fresh('animals')]);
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
     * Register a pet or livestock group under a client.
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
        ]);

        $next = ((int) Animal::max('id')) + 1;
        $defaultCode = $data['category'] === 'pet'
            ? 'PET-2026-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT)
            : strtoupper(substr($data['species'], 0, 2)) . '-' . (100 + $next);

        $animal = $client->animals()->create([
            ...$data,
            'animal_code' => $data['animal_code'] ?: $defaultCode,
            'head_count' => $data['head_count'] ?? 1,
            'approval_status' => 'approved',
            'registered_at' => now()->toDateString(),
        ]);

        AuditLogger::record($request->user(), 'Client Records', 'Added ' . $data['category'], $client->name . ' · ' . $client->client_code, 'Added ' . $animal->name);

        return response()->json(['data' => $animal], 201);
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
}
