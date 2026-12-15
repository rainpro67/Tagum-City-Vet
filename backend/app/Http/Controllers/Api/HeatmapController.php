<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\Event;
use App\Models\Incident;
use App\Models\ServiceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeatmapController extends Controller
{
    /**
     * Aggregate Tagum City barangay coordinates, map incidents, outreach events, and service counts from the database.
     */
    public function index(Request $request): JsonResponse
    {
        $program = $request->string('program', 'all')->toString();
        $barangayFilter = $request->string('barangay', 'all')->toString();
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();

        $incidentQuery = Incident::query()->where('on_map', true);

        if ($request->filled('type') && $request->input('type') !== 'all') {
            $incidentQuery->where('type_index', (int) $request->input('type'));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $incidentQuery->where('status', (int) $request->input('status'));
        }

        if ($barangayFilter !== '' && $barangayFilter !== 'all') {
            $incidentQuery->where('barangay', $barangayFilter);
        }

        if ($from !== '') {
            $incidentQuery->whereDate('incident_date', '>=', $from);
        }

        if ($to !== '') {
            $incidentQuery->whereDate('incident_date', '<=', $to);
        }

        $incidents = $incidentQuery
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->get();

        $eventQuery = Event::query()->where('status', '!=', 'Cancelled');
        if (in_array($program, ['v', 'l', 'c'], true)) {
            $eventQuery->where('program', $program);
        }
        if ($barangayFilter !== '' && $barangayFilter !== 'all') {
            $eventQuery->where('barangay', $barangayFilter);
        }
        if ($from !== '') {
            $eventQuery->whereDate('event_date', '>=', $from);
        }
        if ($to !== '') {
            $eventQuery->whereDate('event_date', '<=', $to);
        }
        $events = $eventQuery->orderBy('event_date')->get();

        $recordsQuery = ServiceRecord::with('client:id,barangay');
        if (in_array($program, ['v', 'l', 'c'], true)) {
            $recordsQuery->where('program', $program);
        }
        if ($from !== '') {
            $recordsQuery->whereDate('service_date', '>=', $from);
        }
        if ($to !== '') {
            $recordsQuery->whereDate('service_date', '<=', $to);
        }
        if ($barangayFilter !== '' && $barangayFilter !== 'all') {
            $recordsQuery->whereHas('client', fn ($q) => $q->where('barangay', $barangayFilter));
        }
        $records = $recordsQuery->get();

        $barangayCoords = Barangay::coordinateList();
        $coordLookup = $barangayCoords->keyBy('name');

        $eventsWithCoords = $events->map(function (Event $event) use ($coordLookup) {
            $pos = $event->barangay ? $coordLookup->get($event->barangay) : null;
            $payload = $event->toArray();
            $payload['latitude'] = $pos['lat'] ?? null;
            $payload['longitude'] = $pos['lng'] ?? null;

            return $payload;
        })->values();

        $barangays = $barangayCoords->map(function (array $b) use ($incidents, $records, $events) {
            $bIncidents = $incidents->where('barangay', $b['name']);
            $bRecords = $records->filter(fn (ServiceRecord $r) => $r->client?->barangay === $b['name']);
            $bEvents = $events->where('barangay', $b['name']);

            return [
                'id' => $b['id'] ?? null,
                'name' => $b['name'],
                'lat' => $b['lat'],
                'lng' => $b['lng'],
                'incidents_total' => $bIncidents->count(),
                'incidents_open' => $bIncidents->where('status', '<', 2)->count(),
                'services_total' => $bRecords->count(),
                'events_total' => $bEvents->count(),
            ];
        })->values();

        return response()->json([
            'barangays' => $barangays,
            'incidents' => $incidents->values(),
            'events' => $eventsWithCoords,
            'summary' => [
                'total_barangays' => $barangays->count(),
                'incidents_on_map' => $incidents->count(),
                'open_incidents' => $incidents->where('status', '<', 2)->count(),
                'active_events' => $events->count(),
                'services_total' => $records->count(),
            ],
        ]);
    }
}
