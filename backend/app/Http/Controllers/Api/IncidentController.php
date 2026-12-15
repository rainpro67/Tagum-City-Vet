<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BannedReporter;
use App\Models\Client;
use App\Models\Incident;
use App\Services\AuditLogger;
use App\Services\IncidentXlsxExporter;
use Database\Seeders\VrmsSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentController extends Controller
{
    /**
     * List reported incidents with optional search, type, status, barangay, date filters, and limit.
     */
    public function index(Request $request): JsonResponse
    {
        $baseQuery = $this->filteredQuery($request, false);
        $summaryRow = (clone $baseQuery)
            ->selectRaw(
                'COUNT(*) as total, '
                . 'COALESCE(SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END), 0) as received, '
                . 'COALESCE(SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END), 0) as in_progress, '
                . 'COALESCE(SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END), 0) as resolved'
            )
            ->first();

        $query = $this->filteredQuery($request, true);
        $filteredTotal = (clone $query)->count();
        $query->orderBy('status')->orderBy('incident_date')->orderBy('id');

        $rawLimit = $request->input('limit');
        $limit = (is_numeric($rawLimit) && (int) $rawLimit > 0) ? min((int) $rawLimit, 500) : null;
        if ($limit !== null) {
            $query->limit($limit);
        }

        $incidents = $query->get();

        $animalOptions = Incident::query()
            ->whereNotNull('animal')
            ->where('animal', '!=', '')
            ->distinct()
            ->orderBy('animal')
            ->pluck('animal')
            ->values();

        $activeBannedNames = BannedReporter::where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereNull('banned_until')->orWhere('banned_until', '>', now());
            })
            ->pluck('name')
            ->merge(Client::where('is_banned', true)->pluck('name'))
            ->map(fn (?string $n) => mb_strtolower(trim((string) $n)))
            ->filter()
            ->flip();

        $incidents->each(function (Incident $inc) use ($activeBannedNames) {
            $nameKey = mb_strtolower(trim((string) $inc->reporter_name));
            $isAnon = $nameKey === '' || $nameKey === 'anonymous';
            $inc->setAttribute('reporter_banned', ! $isAnon && $activeBannedNames->has($nameKey));
        });

        return response()->json([
            'data' => $incidents,
            'meta' => [
                'total' => $filteredTotal,
                'total_all' => Incident::count(),
                'showing' => $incidents->count(),
                'has_more' => $limit !== null && $filteredTotal > $incidents->count(),
                'animals' => $animalOptions,
                'counts' => [
                    'total' => (int) ($summaryRow->total ?? 0),
                    'received' => (int) ($summaryRow->received ?? 0),
                    'in_progress' => (int) ($summaryRow->in_progress ?? 0),
                    'resolved' => (int) ($summaryRow->resolved ?? 0),
                ],
            ],
        ]);
    }

    /**
     * Export filtered reported incidents as CSV or official-layout Excel (.xlsx).
     */
    public function export(Request $request): Response|StreamedResponse
    {
        $incidents = $this->filteredQuery($request, true)
            ->orderBy('status')
            ->orderBy('incident_date')
            ->orderBy('id')
            ->get();

        $format = strtolower($request->string('format', 'csv')->toString());
        $dateSuffix = now()->format('Y-m-d');

        if ($format === 'xlsx') {
            $binary = IncidentXlsxExporter::build($incidents);

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"tagum-vet-incidents-{$dateSuffix}.xlsx\"",
            ]);
        }

        $filename = "tagum-vet-incidents-{$dateSuffix}.csv";

        return response()->streamDownload(function () use ($incidents) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Incident No',
                'Date',
                'Time',
                'Reporter',
                'Contact',
                'Address',
                'Type',
                'Specific Details',
                'Animal',
                'Days Open',
                'Status',
                'Details',
                'Action Taken',
            ]);

            foreach ($incidents as $row) {
                $addressParts = [];
                if ($row->landmark) {
                    $addressParts[] = $row->landmark;
                }
                $brgyPart = 'Brgy. ' . $row->barangay . ($row->purok ? ', Purok ' . $row->purok : '');
                $addressParts[] = $brgyPart;

                fputcsv($out, [
                    $row->incident_no,
                    optional($row->incident_date)->format('Y-m-d') ?? $row->incident_date,
                    $row->incident_time ?? '',
                    $row->reporter_name,
                    $row->contact ?? '',
                    implode(' · ', $addressParts),
                    $row->type_label,
                    $row->specific_details ?? '',
                    $row->animal,
                    $row->days_open . ' d',
                    $row->status_label,
                    $row->details,
                    $row->action_taken ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Build a filtered Incident query for list and export endpoints.
     */
    private function filteredQuery(Request $request, bool $includeStatus = true): Builder
    {
        $query = Incident::query();

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('incident_no', 'like', $like)
                    ->orWhere('reporter_name', 'like', $like)
                    ->orWhere('contact', 'like', $like)
                    ->orWhere('barangay', 'like', $like)
                    ->orWhere('purok', 'like', $like)
                    ->orWhere('landmark', 'like', $like)
                    ->orWhere('animal', 'like', $like)
                    ->orWhere('type_label', 'like', $like)
                    ->orWhere('specific_details', 'like', $like)
                    ->orWhere('details', 'like', $like);
            });
        }

        if ($request->filled('type') && $request->input('type') !== 'all') {
            $query->where('type_index', (int) $request->input('type'));
        }

        if ($includeStatus && $request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', (int) $request->input('status'));
        }

        if ($brgy = $request->string('barangay')->toString()) {
            if ($brgy !== 'all') {
                $query->where('barangay', $brgy);
            }
        }

        if ($animal = trim($request->string('animal')->toString())) {
            if ($animal !== 'all') {
                $query->where('animal', $animal);
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('incident_date', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $query->whereDate('incident_date', '<=', $to);
        }

        return $query;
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
            'incident_date' => ['nullable', 'date'],
            'incident_time' => ['nullable', 'string', 'max:16'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        $year = now()->format('Y');
        $prefix = "RI-{$year}-";
        $maxSuffix = Incident::where('incident_no', 'like', "{$prefix}%")
            ->pluck('incident_no')
            ->map(fn (string $no) => (int) substr($no, strlen($prefix)))
            ->max() ?? 159;

        $nextNum = max($maxSuffix + 1, ((int) Incident::max('id')) + 160);
        do {
            $incidentNo = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
            $nextNum++;
        } while (Incident::where('incident_no', $incidentNo)->exists());

        $coord = collect(VrmsSeeder::BARANGAYS)->firstWhere('name', $data['barangay']);
        $reporterName = trim((string) ($data['reporter_name'] ?? ''));

        $incident = Incident::create([
            'incident_no' => $incidentNo,
            'incident_date' => $data['incident_date'] ?? now()->toDateString(),
            'incident_time' => $data['incident_time'] ?? now()->format('H:i'),
            'reporter_name' => $reporterName !== '' ? $reporterName : 'Anonymous',
            'contact' => trim((string) ($data['contact'] ?? '')),
            'purok' => trim((string) ($data['purok'] ?? '')),
            'barangay' => $data['barangay'],
            'type_index' => $data['type_index'],
            'type_label' => Incident::TYPES[$data['type_index']],
            'animal' => trim($data['animal']),
            'specific_details' => trim((string) ($data['specific_details'] ?? '')),
            'landmark' => trim((string) ($data['landmark'] ?? '')),
            'details' => trim($data['details']),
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
            'type_index' => ['sometimes', 'integer', 'min:0', 'max:4'],
            'animal' => ['sometimes', 'string', 'max:60'],
            'specific_details' => ['nullable', 'string', 'max:160'],
            'barangay' => ['sometimes', 'string', 'max:100'],
            'purok' => ['nullable', 'string', 'max:32'],
            'landmark' => ['nullable', 'string', 'max:160'],
            'details' => ['sometimes', 'string'],
        ]);

        if (array_key_exists('status', $data)) {
            $status = (int) $data['status'];
            $incident->status = $status;
            if ($status >= 1 && ! $incident->acknowledged_at) {
                $incident->acknowledged_at = now();
            }
            if ($status === 2) {
                $incident->resolved_at = $incident->resolved_at ?? now();
            } elseif ($status < 2) {
                $incident->resolved_at = null;
            }
        }

        if (array_key_exists('type_index', $data)) {
            $incident->type_index = (int) $data['type_index'];
            $incident->type_label = Incident::TYPES[$incident->type_index];
        }

        foreach (['action_taken', 'animal', 'specific_details', 'barangay', 'purok', 'landmark', 'details'] as $field) {
            if (array_key_exists($field, $data)) {
                $incident->{$field} = $data[$field];
            }
        }

        if (array_key_exists('on_map', $data)) {
            $incident->on_map = (bool) $data['on_map'];
        }

        $incident->save();

        $actionLabel = match ($incident->status) {
            1 => 'Marked incident in progress',
            2 => 'Resolved incident',
            default => 'Updated incident',
        };
        AuditLogger::record($request->user(), 'Incidents', $actionLabel, $incident->incident_no, $incident->action_taken ?: 'Status updated');

        return response()->json(['data' => $incident]);
    }

    /**
     * Ban or unban a reporter with optional duration, sync matching client record, and log the action.
     */
    public function toggleBan(Request $request, Incident $incident): JsonResponse
    {
        $data = $request->validate([
            'duration' => ['nullable', 'in:24h,3d,7d,30d,permanent'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reporterName = trim((string) $incident->reporter_name);
        if ($reporterName === '' || strcasecmp($reporterName, 'Anonymous') === 0) {
            return response()->json(['message' => 'Anonymous reporters cannot be banned by name.'], 422);
        }

        $client = Client::where('name', $reporterName)->first();
        $currentlyBanned = $incident->reporter_banned;
        $banning = ! $currentlyBanned;

        $duration = $data['duration'] ?? '7d';
        $bannedUntil = match ($duration) {
            '24h' => now()->addHours(24),
            '3d' => now()->addDays(3),
            '7d' => now()->addDays(7),
            '30d' => now()->addDays(30),
            default => null,
        };
        $reason = trim((string) ($data['reason'] ?? '')) ?: 'Flagged from Reported Incidents';

        if ($banning) {
            BannedReporter::where('name', $reporterName)->update(['is_active' => false]);
            BannedReporter::create([
                'name' => $reporterName,
                'contact' => $incident->contact,
                'duration' => $duration,
                'reason' => $reason,
                'banned_until' => $bannedUntil,
                'banned_by' => $request->user()?->name,
                'is_active' => true,
            ]);
        } else {
            BannedReporter::where('name', $reporterName)->update(['is_active' => false]);
        }

        if ($client) {
            $client->update([
                'is_banned' => $banning,
                'ban_reason' => $banning ? $reason : null,
            ]);
        }

        AuditLogger::record(
            $request->user(),
            'Incidents',
            $banning ? 'Banned reporter' : 'Lifted reporter ban',
            $reporterName,
            $banning ? "{$duration} · {$reason}" : $incident->incident_no
        );

        return response()->json([
            'ok' => true,
            'banned' => $banning,
            'duration' => $banning ? $duration : null,
            'banned_until' => $banning ? $bannedUntil?->toIso8601String() : null,
        ]);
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
