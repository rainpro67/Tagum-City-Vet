<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockBatch;
use App\Models\StockItem;
use App\Models\StockLog;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    /**
     * List stock items with active/disposed batches, computed stock status, and recent injection/usage logs.
     */
    public function index(Request $request): JsonResponse
    {
        $items = StockItem::with(['batches' => fn ($q) => $q->orderBy('expiry_date')])->orderBy('name')->get();

        $q = strtolower(trim($request->string('q')->toString()));
        $statusFilter = $request->string('status', 'all')->toString();

        $enriched = $items->map(function (StockItem $item) {
            $activeBatches = $item->batches->where('status', 'active')->values();
            $remaining = (int) $activeBatches->sum('remaining_units');
            $total = (int) $activeBatches->sum('total_units');
            $expiringSoon = $activeBatches->contains(
                fn (StockBatch $b) => $b->expiry_date && $b->expiry_date->lte(now()->addDays(45)) && $b->remaining_units > 0
            );
            $lowStock = $remaining <= $item->low_stock_threshold;

            $badge = $expiringSoon ? 'Expiring soon' : ($lowStock ? 'Low stock' : 'Good');

            return [
                'id' => $item->id,
                'name' => $item->name,
                'category' => $item->category,
                'program' => $item->program,
                'unit' => $item->unit,
                'low_stock_threshold' => $item->low_stock_threshold,
                'remaining_units' => $remaining,
                'total_units' => max($total, $remaining, 1),
                'status_label' => $badge,
                'is_low' => $lowStock,
                'is_expiring' => $expiringSoon,
                'batches' => $item->batches->values(),
            ];
        })->filter(function (array $item) use ($q, $statusFilter) {
            if ($q && ! str_contains(strtolower($item['name'] . ' ' . $item['category']), $q)) {
                return false;
            }
            if ($statusFilter === 'low' && ! $item['is_low']) {
                return false;
            }
            if ($statusFilter === 'expiring' && ! $item['is_expiring']) {
                return false;
            }
            if ($statusFilter === 'good' && ($item['is_low'] || $item['is_expiring'])) {
                return false;
            }

            return true;
        })->values();

        $logs = StockLog::with(['stockItem:id,name,unit', 'batch:id,lot_number'])
            ->orderByDesc('logged_at')
            ->limit(100)
            ->get();

        return response()->json(['data' => $enriched, 'logs' => $logs]);
    }

    /**
     * Add a new stock batch (creating the stock item if needed) and log receipt.
     */
    public function storeBatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'stock_item_id' => ['nullable', 'exists:stock_items,id'],
            'item_name' => ['required_without:stock_item_id', 'nullable', 'string', 'max:120'],
            'category' => ['nullable', 'in:vaccine,medicine,vitamin,supply'],
            'program' => ['nullable', 'in:v,l,c,all'],
            'unit' => ['nullable', 'string', 'max:32'],
            'lot_number' => ['required', 'string', 'max:64'],
            'source' => ['required', 'string', 'max:120'],
            'expiry_date' => ['nullable', 'date'],
            'vials' => ['required', 'integer', 'min:1'],
            'doses_per_vial' => ['required', 'integer', 'min:1'],
        ]);

        if (! empty($data['stock_item_id'])) {
            $item = StockItem::findOrFail($data['stock_item_id']);
        } else {
            $item = StockItem::firstOrCreate(
                ['name' => trim($data['item_name'])],
                [
                    'category' => $data['category'] ?? 'vaccine',
                    'program' => $data['program'] ?? 'v',
                    'unit' => $data['unit'] ?? 'doses',
                    'low_stock_threshold' => 30,
                ]
            );
        }

        $totalUnits = $data['vials'] * $data['doses_per_vial'];

        $batch = StockBatch::create([
            'stock_item_id' => $item->id,
            'lot_number' => $data['lot_number'],
            'source' => $data['source'],
            'expiry_date' => $data['expiry_date'] ?? null,
            'vials' => $data['vials'],
            'doses_per_vial' => $data['doses_per_vial'],
            'total_units' => $totalUnits,
            'remaining_units' => $totalUnits,
            'status' => 'active',
        ]);

        StockLog::create([
            'stock_item_id' => $item->id,
            'stock_batch_id' => $batch->id,
            'action' => 'received',
            'quantity_change' => $totalUnits,
            'given_by' => $request->user()?->name ?? 'Admin',
            'reason' => 'Stock received (' . $data['source'] . ')',
            'logged_at' => now(),
        ]);

        AuditLogger::record($request->user(), 'Stocks', 'Received stock', $item->name . ' · ' . $batch->lot_number, "{$totalUnits} {$item->unit} received");

        return response()->json(['data' => $batch->load('stockItem')], 201);
    }

    /**
     * Record stock usage or manual adjustment on a specific batch.
     */
    public function adjustBatch(Request $request, StockBatch $batch): JsonResponse
    {
        $data = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0'],
            'action' => ['nullable', 'in:used,adjusted'],
            'animal_details' => ['nullable', 'string', 'max:160'],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $newRemaining = max(0, $batch->remaining_units + $data['delta']);
        $batch->update(['remaining_units' => $newRemaining]);

        $item = $batch->stockItem;
        StockLog::create([
            'stock_item_id' => $item->id,
            'stock_batch_id' => $batch->id,
            'action' => $data['action'] ?? ($data['delta'] < 0 ? 'used' : 'adjusted'),
            'quantity_change' => $data['delta'],
            'animal_details' => $data['animal_details'] ?? null,
            'owner_name' => $data['owner_name'] ?? null,
            'given_by' => $request->user()?->name ?? 'Admin',
            'reason' => $data['reason'] ?? 'Manual stock adjustment',
            'logged_at' => now(),
        ]);

        AuditLogger::record(
            $request->user(),
            'Stocks',
            'Adjusted stock',
            $item->name . ' · ' . $batch->lot_number,
            'Quantity changed by ' . $data['delta'] . ' ' . $item->unit
        );

        return response()->json(['data' => $batch->fresh('stockItem')]);
    }

    /**
     * Mark a stock batch as disposed with an audit reason.
     */
    public function disposeBatch(Request $request, StockBatch $batch): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $removed = $batch->remaining_units;
        $batch->update([
            'status' => 'disposed',
            'remaining_units' => 0,
            'disposal_reason' => $data['reason'],
            'disposed_at' => now(),
        ]);

        $item = $batch->stockItem;
        StockLog::create([
            'stock_item_id' => $item->id,
            'stock_batch_id' => $batch->id,
            'action' => 'disposed',
            'quantity_change' => -$removed,
            'given_by' => $request->user()?->name ?? 'Admin',
            'reason' => $data['reason'],
            'logged_at' => now(),
        ]);

        AuditLogger::record($request->user(), 'Stocks', 'Disposed stock batch', $item->name . ' · ' . $batch->lot_number, $data['reason']);

        return response()->json(['data' => $batch]);
    }
}
