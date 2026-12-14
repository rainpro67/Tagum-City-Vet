<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Incident;
use App\Services\AuditLogger;
use Database\Seeders\VrmsSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncidentController extends Controller
{
    /**
     * List reported incidents with optional search, type, status, barangay, and date filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Incident::query();

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('incident_no', 'like', $like)
                    ->orWhere('reporter_name', 'like', $like)
                    ->orWhere('barangay', 'like', $like)
                    ->orWhere('animal', 'like', $like)
                    ->orWhere('details', 'like', $like);
            });
        }

        if ($request->filled('type') && $request->input('type') !== 'all') {
            $query->where('type_index', (int) $request->input('type'));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', (int) $request->input('status'));
        }

        if ($brgy = $request->string('barangay')->toString()) {
            if ($brgy !== 'all') {
                $query->where('barangay', $brgy);
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('incident_date', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $query->whereDate('incident_date', '<=', $to);
        }

        $incidents = $query->orderByDesc('incident_date')->orderByDesc('id')->get();

        return response()->json(['data' => $incidents]);
    }

    /**
     * Create a new incident report and place it on the barangay map.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reporter_name' => ['nullable', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:40'],
            'purok' => ['nullable', 'string', 'max:32'],
            'barangay' => ['required', 'string', 'max:100'],
            'type_index' => ['required', 'integer', 'min:0', 'max:4'],
            'animal' => ['required', 'string', 'max:60'],
            'specific_details' => ['nullable', 'string', 'max:160'],
            'landmark' => ['nullable', 'string', 'max:160'],
            'details' => ['required', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        $nextNum = ((int) Incident::max('id')) + 160;
        $coord = collect(VrmsSeeder::BARANGAYS)->firstWhere('name', $data['barangay']);

        $incident = Incident::create([
            'incident_no' => 'RI-2026-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT),
            'incident_date' => now()->toDateString(),
            'incident_time' => now()->format('H:i'),
            'reporter_name' => $data['reporter_name'] ?: 'Anonymous',
            'contact' => $data['contact'] ?? '',
            'purok' => $data['purok'] ?? '',
            'barangay' => $data['barangay'],
            'type_index' => $data['type_index'],
            'type_label' => Incident::TYPES[$data['type_index']],
            'animal' => $data['animal'],
            'specific_details' => $data['specific_details'] ?? '',
            'landmark' => $data['landmark'] ?? '',
            'details' => $data['details'],
            'status' => 0,
            'latitude' => $data['latitude'] ?? ($coord['lat'] ?? 7.4470),
            'longitude' => $data['longitude'] ?? ($coord['lng'] ?? 125.8117),
            'on_map' => true,
            'photos' => [],
        ]);

        AuditLogger::record($request->user(), 'Incidents', 'Added incident', $incident->incident_no, mb_substr($incident->details, 0, 80));

        return response()->json(['data' => $incident], 201);
    }

    /**
     * Acknowledge, resolve, or update action notes on an incident.
     */
    public function update(Request $request, Incident $incident): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'integer', 'min:0', 'max:2'],
            'action_taken' => ['nullable', 'string'],
            'on_map' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('status', $data)) {
            $status = (int) $data['status'];
            $incident->status = $status;
            if ($status >= 1 && ! $incident->acknowledged_at) {
                $incident->acknowledged_at = now();
            }
            if ($status === 2) {
                $incident->resolved_at = now();
            } elseif ($status < 2) {
                $incident->resolved_at = null;
            }
        }

        if (array_key_exists('action_taken', $data)) {
            $incident->action_taken = $data['action_taken'];
        }

        if (array_key_exists('on_map', $data)) {
            $incident->on_map = (bool) $data['on_map'];
        }

        $incident->save();

        $actionLabel = match ($incident->status) {
            1 => 'Acknowledged incident',
            2 => 'Resolved incident',
            default => 'Updated incident',
        };
        AuditLogger::record($request->user(), 'Incidents', $actionLabel, $incident->incident_no, $incident->action_taken ?: 'Status updated');

        return response()->json(['data' => $incident]);
    }

    /**
     * Ban or unban a reporter by name/contact if matching a client record, and log the action.
     */
    public function toggleBan(Request $request, Incident $incident): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $client = Client::where('name', $incident->reporter_name)->first();
        $banning = $client ? ! $client->is_banned : true;

        if ($client) {
            $client->update([
                'is_banned' => $banning,
                'ban_reason' => $banning ? ($data['reason'] ?? 'Abusive incident reports') : null,
            ]);
        }

        AuditLogger::record(
            $request->user(),
            'Incidents',
            $banning ? 'Banned reporter' : 'Lifted reporter ban',
            $incident->reporter_name,
            $data['reason'] ?? $incident->incident_no
        );

        return response()->json(['ok' => true, 'banned' => $banning]);
    }

    /**
     * Delete an incident report.
     */
    public function destroy(Request $request, Incident $incident): JsonResponse
    {
        $no = $incident->incident_no;
        $incident->delete();
        AuditLogger::record($request->user(), 'Incidents', 'Deleted incident', $no, 'Incident removed');

        return response()->json(['ok' => true]);
    }
}
