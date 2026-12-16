<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Barangay;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Event;
use App\Models\Incident;
use App\Models\ServiceRecord;
use App\Models\StockBatch;
use App\Models\StockItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Aggregate KPIs, program breakdown charts, upcoming items, and barangay heatmap data.
     */
    public function summary(Request $request): JsonResponse
    {
        $program = $request->string('program', 'all')->toString();

        $recordsQuery = ServiceRecord::with(['client:id,name,barangay', 'animal:id,name,species,breed']);
        if (in_array($program, ['v', 'l', 'c'], true)) {
            $recordsQuery->where('program', $program);
        }
        if ($request->filled('from')) {
            $recordsQuery->whereDate('service_date', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $recordsQuery->whereDate('service_date', '<=', $request->input('to'));
        }
        $recordsCount = (clone $recordsQuery)->count();
        $walkIns = (clone $recordsQuery)->whereNull('booking_id')->count();
        $records = $recordsQuery->orderByDesc('service_date')->get();

        $stockSummary = $this->summarizeStocks();

        $animalSpecies = Animal::query()
            ->select('category', 'species')
            ->selectRaw('SUM(head_count) as total')
            ->groupBy('category', 'species')
            ->get();
        $petSpecies = $animalSpecies->where('category', 'pet')->map(fn ($row) => [
            'species' => $row->species ?: 'Unknown',
            'total' => (int) $row->total,
        ])->values();
        $livestockSpecies = $animalSpecies->where('category', 'livestock')->map(fn ($row) => [
            'species' => $row->species ?: 'Unknown',
            'total' => (int) $row->total,
        ])->values();
        $animalStats = [
            'pets' => $petSpecies,
            'livestock' => $livestockSpecies,
            'pet_total' => (int) $petSpecies->sum('total'),
            'livestock_total' => (int) $livestockSpecies->sum('total'),
        ];

        $speciesBreakdown = $records
            ->groupBy(fn (ServiceRecord $r) => $r->animal?->species ?? 'Livestock')
            ->map->count()
            ->sortDesc();

        $programCounts = [
            'v' => ServiceRecord::where('program', 'v')->count(),
            'l' => ServiceRecord::where('program', 'l')->count(),
            'c' => ServiceRecord::where('program', 'c')->count(),
        ];

        $incidents = Incident::orderByDesc('incident_date')->orderByDesc('id')->get();
        $events = Event::orderBy('event_date')->get();
        $trendEnd = now()->startOfDay();
        $trendStart = $trendEnd->copy()->subDays(6);
        $trendRecords = ServiceRecord::with('animal:id,species,category,head_count')
            ->whereBetween('service_date', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->orderBy('service_date')
            ->get();
        $trendIncidents = Incident::whereBetween('incident_date', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->orderBy('incident_date')
            ->get();

        $barangayStats = Barangay::coordinateList()->map(function (array $b) use ($incidents, $records) {
            $bIncidents = $incidents->where('barangay', $b['name']);
            $bRecords = $records->filter(fn (ServiceRecord $r) => $r->client?->barangay === $b['name']);

            return [
                'name' => $b['name'],
                'lat' => $b['lat'],
                'lng' => $b['lng'],
                'incidents_total' => $bIncidents->count(),
                'incidents_open' => $bIncidents->where('status', '<', 2)->count(),
                'services_total' => $bRecords->count(),
            ];
        })->values();

        return response()->json([
            'records_count' => $recordsCount,
            'walk_ins' => $walkIns,
            'animal_stats' => $animalStats,
            'stocks' => $stockSummary['items'],
            'stock_attention' => $stockSummary['attention_count'],
            'kpis' => [
                'all_animals' => $animalStats['pet_total'] + $animalStats['livestock_total'],
                'bookings' => Booking::count(),
                'clients' => Client::count(),
                'pets' => $animalStats['pet_total'],
                'livestock_heads' => $animalStats['livestock_total'],
                'pending_approvals' => Animal::where('approval_status', 'pending')->count(),
                'vaccinations' => $programCounts['v'],
                'livestock_treatments' => $programCounts['l'],
                'castrations' => $programCounts['c'],
                'incidents' => $incidents->count(),
                'open_incidents' => $incidents->where('status', '<', 2)->count(),
                'pending_bookings' => Booking::where('status', 'Pending')->count(),
                'ongoing_events' => $events->where('status', 'Ongoing')->count(),
                'low_stock_alerts' => $stockSummary['low_stock_count'],
                'expiring_stock_alerts' => $stockSummary['expiring_soon_count'],
            ],
            'charts' => [
                'by_program' => $programCounts,
                'by_species' => $speciesBreakdown,
            ],
            'upcoming_bookings' => Booking::with('client:id,client_code,name,barangay')
                ->whereIn('status', ['Pending', 'Approved'])
                ->whereDate('booking_date', '>=', $trendEnd->toDateString())
                ->orderBy('booking_date')
                ->limit(6)
                ->get(),
            'ongoing_events' => $events->whereIn('status', ['Ongoing', 'Upcoming'])->values()->take(5),
            'latest_records' => $records->take(8)->values(),
            'trend_records' => $trendRecords,
            'trend_incidents' => $trendIncidents,
            'heatmap' => [
                'barangays' => $barangayStats,
                'incidents' => $incidents->where('on_map', true)->values(),
                'events' => $events->where('status', '!=', 'Cancelled')->values(),
            ],
        ]);
    }

    /**
     * Period-aware dashboard summary backed by service records, incidents, bookings, and stocks.
     */
    public function frontendSummary(Request $request): JsonResponse
    {
        [$from, $to] = $this->resolveDateRange($request);
        $category = $this->resolveCategory($request);
        $metric = $this->resolveMetric($request);

        $windowStart = min($from, now()->subDays(6)->toDateString());
        $windowEnd = max($to, now()->toDateString());

        $recordsQuery = ServiceRecord::with(['client:id,name,barangay', 'animal:id,name,species,breed,head_count'])
            ->whereDate('service_date', '>=', $windowStart)
            ->whereDate('service_date', '<=', $windowEnd);

        if ($category !== 'a') {
            $recordsQuery->where('program', $category);
        }

        $records = $recordsQuery
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ServiceRecord $r) => $this->serializeServiceRecord($r))
            ->values();

        $incidents = Incident::query()
            ->whereDate('incident_date', '>=', $windowStart)
            ->whereDate('incident_date', '<=', $windowEnd)
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Incident $inc) => $this->serializeIncident($inc))
            ->values();

        $periodRecords = $records->filter(fn (array $r) => $r['date'] >= $from && $r['date'] <= $to)->values();
        $periodIncidents = $incidents->filter(fn (array $inc) => $inc['date'] >= $from && $inc['date'] <= $to)->values();

        $petCount = $periodRecords
            ->filter(fn (array $r) => in_array(strtolower($r['species']), ['dog', 'cat'], true))
            ->sum('quantity');

        $livestockCount = $periodRecords
            ->filter(fn (array $r) => ! in_array(strtolower($r['species']), ['dog', 'cat'], true))
            ->sum('quantity');

        $walkIns = $periodRecords
            ->where('walk_in', true)
            ->sum(fn (array $r) => $metric === 'q' ? $r['quantity'] : 1);

        $upcomingBookingsCount = Booking::query()
            ->when($category !== 'a', fn ($q) => $q->where('program', $category))
            ->whereIn('status', ['Pending', 'Approved', 'Confirmed'])
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->count();

        $pendingBookingsCount = Booking::query()
            ->when($category !== 'a', fn ($q) => $q->where('program', $category))
            ->where('status', 'Pending')
            ->count();

        $stockSummary = $this->summarizeStocks();

        $rankingSource = $metric === 'p' ? $periodIncidents : $periodRecords;
        $barangayTotals = $rankingSource->groupBy('barangay')->map(
            fn ($rows) => $rows->sum(fn (array $row) => $metric === 'q' ? $row['quantity'] : 1)
        );

        $barangays = Barangay::coordinateList()->map(fn (array $b) => [
            'name' => $b['name'],
            'total' => (int) ($barangayTotals->get($b['name']) ?? 0),
        ])->values();

        return response()->json([
            'records' => $records,
            'reports' => $incidents,
            'incidents' => $incidents,
            'kpis' => [
                'all_animals' => (int) ($petCount + $livestockCount),
                'pets' => (int) $petCount,
                'livestock' => (int) $livestockCount,
                'bookings' => $upcomingBookingsCount,
                'pending_bookings' => $pendingBookingsCount,
                'incidents' => $periodIncidents->count(),
            ],
            'walk_ins' => (int) $walkIns,
            'stocks' => $stockSummary['items'],
            'stock_attention' => $stockSummary['attention_count'],
            'barangays' => $barangays,
        ]);
    }

    /**
     * Upcoming clinic and field bookings for the dashboard appointments strip.
     */
    public function upcomingBookings(Request $request): JsonResponse
    {
        $category = $this->resolveCategory($request);

        $bookings = Booking::with('client:id,client_code,name,barangay')
            ->when($category !== 'a', fn ($q) => $q->where('program', $category))
            ->whereIn('status', ['Pending', 'Approved', 'Confirmed'])
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->orderBy('booking_date')
            ->orderBy('time_slot')
            ->limit(12)
            ->get()
            ->map(function (Booking $booking) {
                return [
                    'id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'client_id' => $booking->client_id,
                    'client' => $booking->client,
                    'clientName' => $booking->client?->name ?? 'Client',
                    'program' => $booking->program,
                    'service' => $booking->service,
                    'visit_place' => $booking->visit_place,
                    'barangay' => $booking->barangay,
                    'place' => $booking->visit_place ?: $booking->barangay,
                    'booking_date' => $booking->booking_date?->format('Y-m-d'),
                    'date_label' => $booking->booking_date?->format('M j'),
                    'time_slot' => $booking->time_slot,
                    'time' => $booking->time_slot,
                    'status' => $booking->status,
                ];
            })
            ->values();

        return response()->json([
            'bookings' => $bookings,
        ]);
    }

    /**
     * Active and upcoming veterinary events for the dashboard events card.
     */
    public function events(Request $request): JsonResponse
    {
        $category = $this->resolveCategory($request);

        $events = Event::query()
            ->when($category !== 'a', fn ($q) => $q->where('program', $category))
            ->whereIn('status', ['Ongoing', 'Upcoming'])
            ->orderBy('event_date')
            ->limit(10)
            ->get();

        return response()->json([
            'events' => $events,
        ]);
    }

    private function resolveDateRange(Request $request): array
    {
        $today = now()->startOfDay();
        $period = $request->string('period', 'today')->toString();

        $defaultFrom = match ($period) {
            'yesterday' => $today->copy()->subDay(),
            '7' => $today->copy()->subDays(6),
            '30' => $today->copy()->subDays(29),
            'month' => $today->copy()->startOfMonth(),
            default => $today->copy(),
        };
        $defaultTo = $period === 'yesterday' ? $today->copy()->subDay() : $today->copy();

        $from = $this->parseDate($request->query('from')) ?? $defaultFrom->toDateString();
        $to = $this->parseDate($request->query('to')) ?? $defaultTo->toDateString();

        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveCategory(Request $request): string
    {
        $category = strtolower($request->string('category', 'a')->toString());

        return in_array($category, ['a', 'v', 'l', 'c'], true) ? $category : 'a';
    }

    private function resolveMetric(Request $request): string
    {
        $metric = strtolower($request->string('metric', 'r')->toString());

        return in_array($metric, ['r', 'q', 'p'], true) ? $metric : 'r';
    }

    private function serializeServiceRecord(ServiceRecord $record): array
    {
        $headCounts = is_array($record->head_counts) ? $record->head_counts : [];
        $species = $record->animal?->species
            ?? (count($headCounts) ? (string) array_key_first($headCounts) : 'Livestock');
        $quantity = count($headCounts)
            ? (int) array_sum($headCounts)
            : (int) ($record->animal?->head_count ?? 1);

        return [
            'id' => $record->id,
            'program' => $record->program,
            'category' => $record->program,
            'booking_id' => $record->booking_id,
            'walk_in' => $record->booking_id === null,
            'source' => $record->booking_id === null ? 'walk-in' : 'booking',
            'date' => $record->service_date?->format('Y-m-d'),
            'service_date' => $record->service_date?->format('Y-m-d'),
            'time' => $record->created_at?->format('H:i') ?? '',
            'created_at' => $record->created_at?->toISOString(),
            'barangay' => $record->client?->barangay ?? 'Unspecified',
            'species' => $species,
            'quantity' => max(1, $quantity),
            'head_count' => max(1, $quantity),
            'treatment_type' => $record->treatment_type ?? 'Service recorded',
            'vaccine_or_drug' => $record->vaccine_or_drug,
            'batch_lot_no' => $record->batch_lot_no,
            'handled_by' => $record->handled_by,
            'technician' => $record->technician,
            'remarks' => $record->remarks,
            'client' => $record->client ? [
                'id' => $record->client->id,
                'name' => $record->client->name,
                'barangay' => $record->client->barangay,
            ] : null,
            'animal' => $record->animal ? [
                'id' => $record->animal->id,
                'name' => $record->animal->name,
                'species' => $record->animal->species,
                'breed' => $record->animal->breed,
                'head_count' => $record->animal->head_count,
            ] : null,
        ];
    }

    private function serializeIncident(Incident $incident): array
    {
        return [
            'id' => $incident->id,
            'incident_no' => $incident->incident_no,
            'category' => 'a',
            'date' => $incident->incident_date?->format('Y-m-d'),
            'report_date' => $incident->incident_date?->format('Y-m-d'),
            'incident_date' => $incident->incident_date?->format('Y-m-d'),
            'time' => $incident->incident_time ?? '',
            'barangay' => $incident->barangay,
            'reporter_name' => $incident->reporter_name,
            'species' => $incident->animal,
            'animal' => $incident->animal,
            'quantity' => 1,
            'type_index' => $incident->type_index,
            'type_label' => $incident->type_label,
            'treatment_type' => $incident->type_label,
            'details' => $incident->details,
            'status' => $incident->status,
        ];
    }

    private function summarizeStocks(): array
    {
        $stockItems = StockItem::with(['batches' => fn ($q) => $q->where('status', 'active')])->get();
        $lowStockCount = 0;
        $expiringSoonCount = 0;
        $attentionCount = 0;

        $items = $stockItems->map(function (StockItem $item) use (&$lowStockCount, &$expiringSoonCount, &$attentionCount) {
            $remaining = (int) $item->batches->sum('remaining_units');
            $lowStock = $remaining <= $item->low_stock_threshold;
            $hasExpiring = $item->batches->contains(
                fn (StockBatch $b) => $b->expiry_date && $b->expiry_date->lte(now()->addDays(45))
            );
            $needsAttention = $lowStock || $hasExpiring;

            if ($lowStock) {
                $lowStockCount++;
            }
            if ($hasExpiring) {
                $expiringSoonCount++;
            }
            if ($needsAttention) {
                $attentionCount++;
            }

            return [
                'id' => $item->id,
                'name' => $item->name,
                'category' => $item->category,
                'program' => $item->program,
                'unit' => $item->unit,
                'available_units' => $remaining,
                'remaining_units' => $remaining,
                'low_stock_threshold' => $item->low_stock_threshold,
                'low_stock' => $lowStock,
                'expiring_soon' => $hasExpiring,
                'needs_attention' => $needsAttention,
            ];
        })->sortBy([
            ['needs_attention', 'desc'],
            ['available_units', 'asc'],
        ])->values()->all();

        return [
            'items' => $items,
            'low_stock_count' => $lowStockCount,
            'expiring_soon_count' => $expiringSoonCount,
            'attention_count' => $attentionCount,
        ];
    }
}
