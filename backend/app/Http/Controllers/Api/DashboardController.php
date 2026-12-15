<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Event;
use App\Models\Incident;
use App\Models\ServiceRecord;
use App\Models\StockBatch;
use App\Models\StockItem;
use Database\Seeders\VrmsSeeder;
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

        $stockItems = StockItem::with(['batches' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get();
        $lowStockCount = 0;
        $expiringSoonCount = 0;
        $stockSummary = [];

        foreach ($stockItems as $item) {
            $remaining = (int) $item->batches->sum('remaining_units');
            $lowStock = $remaining <= $item->low_stock_threshold;
            if ($lowStock) {
                $lowStockCount++;
            }
            $hasExpiring = $item->batches->contains(
                fn (StockBatch $b) => $b->expiry_date && $b->expiry_date->lte(now()->addDays(45))
            );
            if ($hasExpiring) {
                $expiringSoonCount++;
            }
            $stockSummary[] = [
                'name' => $item->name,
                'count' => $remaining,
                'needs_attention' => $lowStock || $hasExpiring,
            ];
        }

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

        $barangayStats = collect(VrmsSeeder::BARANGAYS)->map(function (array $b) use ($incidents, $records) {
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
            'stocks' => $stockSummary,
            'stock_attention' => $lowStockCount,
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
                'low_stock_alerts' => $lowStockCount,
                'expiring_stock_alerts' => $expiringSoonCount,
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
}
