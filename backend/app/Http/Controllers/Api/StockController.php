<?php

namespace App\Http\Controllers\Api;

use App\Exports\StockHistoryExport;
use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\MedicineHistory;
use App\Models\StockBatch;
use App\Models\StockItem;
use App\Models\StockLog;
use App\Services\StockItemLifecycle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class StockController extends Controller
{
    public function __construct(private readonly StockItemLifecycle $stockItemLifecycle)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:all,low,expiring,good'],
        ]);

        $items = StockItem::with(['batches' => fn ($query) => $query
            ->where('status', 'active')
            ->orderBy('expiry_date')])
            ->orderBy('name')
            ->get()
            ->map(function (StockItem $item) {
                $remaining = (int) $item->batches->sum('remaining_units');
                $total = (int) $item->batches->sum('total_units');
                $soonestExpiry = $item->batches
                    ->filter(fn (StockBatch $batch) => $batch->expiry_date
                        && $batch->expiry_date->gte(today()))
                    ->sortBy('expiry_date')
                    ->first();
                $isExpiring = $soonestExpiry
                    && $soonestExpiry->expiry_date->lte(today()->addDays(30));
                $isLow = $remaining <= $item->low_stock_threshold;

                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'category' => $item->category,
                    'program' => $item->program,
                    'unit' => $item->unit,
                    'low_stock_threshold' => $item->low_stock_threshold,
                    'remaining_units' => $remaining,
                    'total_units' => $total,
                    'status_label' => $isExpiring ? 'Expiring soon' : ($isLow ? 'Low stock' : 'Good'),
                    'is_low' => $isLow,
                    'is_expiring' => (bool) $isExpiring,
                    'nearest_expiry' => $soonestExpiry?->expiry_date?->toDateString(),
                    'updated_at' => $item->updated_at?->toIso8601String(),
                    'batches' => $item->batches->values(),
                ];
            });

        $search = mb_strtolower(trim($filters['q'] ?? ''));
        $status = $filters['status'] ?? 'all';
        $items = $items->filter(function (array $item) use ($search, $status) {
            if ($search && ! str_contains(mb_strtolower($item['name'] . ' ' . $item['category'] . ' ' . $item['program']), $search)) {
                return false;
            }

            return match ($status) {
                'low' => $item['is_low'],
                'expiring' => $item['is_expiring'],
                'good' => ! $item['is_low'] && ! $item['is_expiring'],
                default => true,
            };
        })->values();

        $logs = Schema::hasTable('stock_logs')
            ? StockLog::with(['item:id,name,unit', 'batch:id,lot_number', 'user:id,name'])
                ->orderByDesc('logged_at')
                ->limit(100)
                ->get()
            : [];

        return response()->json(['data' => $items, 'logs' => $logs]);
    }

    public function history(Request $request, string $item): JsonResponse
    {
        $item = StockItem::withTrashed()->findOrFail($item);
        $request->validate(['search' => ['nullable', 'string', 'max:120'], 'page' => ['nullable', 'integer', 'min:1']]);
        $expiringBatch = $this->expiringBatch($item);
        $paginator = $this->historyQuery($item, $request)->orderByDesc('given_at')->paginate(14);

        return response()->json([
            'data' => $paginator->getCollection()
                ->map(fn (MedicineHistory $history) => $this->formatHistoryRow($history, $expiringBatch?->id))
                ->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'summary' => $this->formatExpiringBatch($expiringBatch),
        ]);
    }

    public function exportHistory(Request $request, string $item)
    {
        $item = StockItem::withTrashed()->findOrFail($item);
        $data = $request->validate([
            'format' => ['required', 'in:xlsx,pdf,csv'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $expiringBatchId = $this->expiringBatch($item)?->id;
        $rows = $this->historyQuery($item, $request)
            ->orderByDesc('given_at')
            ->get()
            ->map(fn (MedicineHistory $history) => $this->formatHistoryRow($history, $expiringBatchId))
            ->all();

        if (in_array($data['format'], ['xlsx', 'csv'], true)) {
            if (! class_exists(Excel::class)) {
                return response()->json([
                    'message' => 'Install spreadsheet export support with: composer require maatwebsite/excel',
                ], 501);
            }

            $filename = 'stock-history-' . $item->id . '.' . $data['format'];

            return Excel::download(new StockHistoryExport($rows), $filename, $data['format'] === 'csv'
                ? \Maatwebsite\Excel\Excel::CSV
                : \Maatwebsite\Excel\Excel::XLSX);
        }

        if (! class_exists(Pdf::class)) {
            return response()->json([
                'message' => 'Install PDF export support with: composer require barryvdh/laravel-dompdf',
            ], 501);
        }

        return Pdf::loadView('exports.stock-history', ['rows' => $rows, 'item' => $item])
            ->download('stock-history-' . $item->id . '.pdf');
    }

    public function storeBatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'stock_item_id' => ['nullable', 'exists:stock_items,id'],
            'item_name' => ['required_without:stock_item_id', 'nullable', 'string', 'max:191'],
            'category' => ['nullable', 'in:vaccine,medicine,vitamin,supply'],
            'program' => ['required_without:stock_item_id', 'nullable', 'in:v,l,c,all,Vaccination,Livestock,Castration,Others'],
            'unit' => ['nullable', 'string', 'max:30'],
            'lot_number' => ['required', 'string', 'max:100'],
            'source' => ['required', 'string', 'max:191'],
            'expiry_date' => ['nullable', 'date'],
            'vials' => ['required', 'integer', 'min:1'],
            'doses_per_vial' => ['required', 'integer', 'min:1'],
        ]);

        $result = DB::transaction(function () use ($data, $request) {
            if (isset($data['stock_item_id'])) {
                $item = StockItem::query()->lockForUpdate()->findOrFail($data['stock_item_id']);
            } else {
                $itemName = trim($data['item_name']);
                $item = StockItem::withTrashed()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($itemName)])
                    ->orderByRaw('deleted_at IS NULL')
                    ->lockForUpdate()
                    ->first();

                if ($item?->trashed()) {
                    $item->restore();
                }

                $item ??= StockItem::create([
                    'name' => $itemName,
                    'category' => $data['category'] ?? 'vaccine',
                    'program' => $data['program'] ?? 'v',
                    'unit' => $data['unit'] ?? 'doses',
                    'low_stock_threshold' => 30,
                ]);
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
                'user_id' => $request->user()->id,
                'action' => 'add',
                'quantity_change' => $totalUnits,
                'reason' => 'Stock received from ' . $data['source'],
                'logged_at' => now(),
            ]);
            $item->touch();

            return $batch->load('item');
        });

        return response()->json(['data' => $result], 201);
    }

    public function useBatch(Request $request, StockBatch $batch): JsonResponse
    {
        $data = $request->validate([
            'animal_id' => ['required', 'exists:animals,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'unit' => ['required', 'string', 'max:30'],
        ]);

        $result = DB::transaction(function () use ($data, $batch, $request) {
            StockItem::query()->lockForUpdate()->findOrFail($batch->stock_item_id);
            $lockedBatch = StockBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            if ($lockedBatch->status !== 'active') {
                throw ValidationException::withMessages([
                    'batch' => 'This batch is not active and cannot be used.',
                ]);
            }

            if ($lockedBatch->expiry_date && $lockedBatch->expiry_date->lt(today())) {
                throw ValidationException::withMessages([
                    'batch' => 'This batch has expired and cannot be used.',
                ]);
            }

            if ($lockedBatch->remaining_units < 1) {
                throw ValidationException::withMessages([
                    'batch' => 'There is not enough stock in this batch.',
                ]);
            }

            $lockedBatch->decrement('remaining_units', 1);
            if ($lockedBatch->fresh()->remaining_units <= 0) {
                $lockedBatch->update(['status' => 'depleted']);

                StockLog::create([
                    'stock_item_id' => $lockedBatch->stock_item_id,
                    'stock_batch_id' => $lockedBatch->id,
                    'user_id' => $request->user()->id,
                    'action' => 'depleted',
                    'quantity_change' => 0,
                    'reason' => 'Batch used up',
                    'logged_at' => now(),
                ]);
            }
            StockItem::whereKey($lockedBatch->stock_item_id)->update(['updated_at' => now()]);

            $history = MedicineHistory::create([
                'stock_batch_id' => $lockedBatch->id,
                'animal_id' => $data['animal_id'],
                'user_id' => $request->user()->id,
                'amount' => $data['amount'],
                'unit' => $data['unit'],
                'given_at' => now(),
            ]);
            $removedItem = $this->stockItemLifecycle->removeIfOutOfStock(
                (int) $lockedBatch->stock_item_id,
                (int) $request->user()->id
            );

            return ['history' => $history, 'removed_item' => $removedItem];
        });

        return response()->json([
            'data' => $result['history']->load(['animal.client', 'batch', 'user']),
            'item_removed' => $result['removed_item'] !== null,
            'item_name' => $result['removed_item']['name'] ?? null,
        ], 201);
    }

    public function adjustBatch(Request $request, StockBatch $batch): JsonResponse
    {
        $data = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = DB::transaction(function () use ($batch, $data, $request) {
            StockItem::query()->lockForUpdate()->findOrFail($batch->stock_item_id);
            $lockedBatch = StockBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($lockedBatch->status !== 'active') {
                throw ValidationException::withMessages([
                    'batch' => 'Only active batches can be adjusted.',
                ]);
            }

            $oldRemaining = (int) $lockedBatch->remaining_units;
            $newRemaining = max(0, $oldRemaining + $data['delta']);
            $quantityChange = $newRemaining - $oldRemaining;
            $lockedBatch->update([
                'remaining_units' => $newRemaining,
                'status' => $newRemaining <= 0 ? 'depleted' : 'active',
            ]);

            StockLog::create([
                'stock_item_id' => $lockedBatch->stock_item_id,
                'stock_batch_id' => $lockedBatch->id,
                'user_id' => $request->user()->id,
                'action' => 'adjust',
                'quantity_change' => $quantityChange,
                'reason' => $data['reason'] ?? 'Manual stock adjustment',
                'logged_at' => now(),
            ]);

            if ($newRemaining <= 0) {
                StockLog::create([
                    'stock_item_id' => $lockedBatch->stock_item_id,
                    'stock_batch_id' => $lockedBatch->id,
                    'user_id' => $request->user()->id,
                    'action' => 'depleted',
                    'quantity_change' => 0,
                    'reason' => 'Batch used up',
                    'logged_at' => now(),
                ]);
            }

            StockItem::whereKey($lockedBatch->stock_item_id)->update(['updated_at' => now()]);
            $removedItem = $this->stockItemLifecycle->removeIfOutOfStock(
                (int) $lockedBatch->stock_item_id,
                (int) $request->user()->id
            );

            return [
                'batch' => $lockedBatch->fresh('item'),
                'removed_item' => $removedItem,
            ];
        });

        return response()->json([
            'data' => $result['batch'],
            'item_removed' => $result['removed_item'] !== null,
            'item_name' => $result['removed_item']['name'] ?? null,
        ]);
    }

    public function disposeBatch(Request $request, StockBatch $batch): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'in:Expired,Damaged,Contaminated,Other'],
        ]);

        $result = DB::transaction(function () use ($batch, $data, $request) {
            StockItem::query()->lockForUpdate()->findOrFail($batch->stock_item_id);
            $lockedBatch = StockBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($lockedBatch->status !== 'active') {
                throw ValidationException::withMessages([
                    'batch' => 'This batch has already been disposed.',
                ]);
            }
            $removedUnits = $lockedBatch->remaining_units;
            $lockedBatch->update([
                'status' => 'disposed',
                'remaining_units' => 0,
                'disposal_reason' => $data['reason'],
                'disposed_at' => now(),
            ]);

            StockLog::create([
                'stock_item_id' => $lockedBatch->stock_item_id,
                'stock_batch_id' => $lockedBatch->id,
                'user_id' => $request->user()->id,
                'action' => 'dispose',
                'quantity_change' => -$removedUnits,
                'reason' => $data['reason'],
                'logged_at' => now(),
            ]);
            StockItem::whereKey($lockedBatch->stock_item_id)->update(['updated_at' => now()]);
            $removedItem = $this->stockItemLifecycle->removeIfOutOfStock(
                (int) $lockedBatch->stock_item_id,
                (int) $request->user()->id
            );

            return [
                'batch' => $lockedBatch->fresh('item'),
                'removed_item' => $removedItem,
            ];
        });

        return response()->json([
            'data' => $result['batch'],
            'item_removed' => $result['removed_item'] !== null,
            'item_name' => $result['removed_item']['name'] ?? null,
        ]);
    }

    public function destroyItem(Request $request, StockItem $item): JsonResponse
    {
        $user = $request->user();
        if (! $user?->hasPageActionPermission('st', 'adj')) {
            return response()->json(['message' => 'You are not authorized to manage stocks.'], 403);
        }

        $result = DB::transaction(function () use ($item, $user) {
            $lockedItem = StockItem::query()->lockForUpdate()->findOrFail($item->id);
            $batches = $lockedItem->batches()->lockForUpdate()->get(['id', 'status', 'remaining_units']);
            $hasHistory = $batches->isNotEmpty()
                && MedicineHistory::whereIn('stock_batch_id', $batches->modelKeys())->exists();

            if ($hasHistory) {
                $lockedItem->batches()->where('status', 'active')->update([
                    'status' => 'disposed',
                    'remaining_units' => 0,
                ]);
                StockLog::create([
                    'stock_item_id' => $lockedItem->id,
                    'stock_batch_id' => null,
                    'user_id' => $user->id,
                    'action' => 'delete_item',
                    'quantity_change' => 0,
                    'reason' => 'Item deleted',
                    'logged_at' => now(),
                ]);
                $lockedItem->delete();

                return ['name' => $lockedItem->name, 'permanently_deleted' => false];
            }

            StockLog::where('stock_item_id', $lockedItem->id)->delete();
            $lockedItem->batches()->delete();
            $name = $lockedItem->name;
            $lockedItem->forceDelete();

            return ['name' => $name, 'permanently_deleted' => true];
        });

        return response()->json([
            'message' => 'Stock item deleted.',
            'item_name' => $result['name'],
            'permanently_deleted' => $result['permanently_deleted'],
        ]);
    }

    public function searchAnimals(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $search = trim($data['q'] ?? '');

        if ($search === '') {
            return response()->json(['data' => []]);
        }

        $animals = Animal::with('client:id,name')
            ->where(function (Builder $query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('client', fn (Builder $clientQuery) => $clientQuery->where('name', 'like', '%' . $search . '%'));
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'client_id', 'name', 'species'])
            ->map(fn (Animal $animal) => [
                'id' => $animal->id,
                'name' => $animal->name,
                'species' => $animal->species,
                'owner_name' => $animal->client?->name,
            ]);

        return response()->json(['data' => $animals]);
    }

    private function historyQuery(StockItem $item, Request $request): Builder
    {
        $query = MedicineHistory::with([
            'animal:id,client_id,name,species',
            'animal.client:id,name',
            'batch:id,stock_item_id,lot_number,expiry_date,vials,doses_per_vial,remaining_units,status',
            'user:id,name',
        ])->whereHas('batch', fn (Builder $batchQuery) => $batchQuery->where('stock_item_id', $item->id));

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function (Builder $historyQuery) use ($search) {
                $historyQuery->whereHas('animal', fn (Builder $animalQuery) => $animalQuery->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('animal.client', fn (Builder $clientQuery) => $clientQuery->where('name', 'like', '%' . $search . '%'));
            });
        }

        return $query;
    }

    private function expiringBatch(StockItem $item): ?StockBatch
    {
        return $item->batches()
            ->where('status', 'active')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', today())
            ->whereDate('expiry_date', '<=', today()->addDays(30))
            ->orderBy('expiry_date')
            ->first();
    }

    private function formatExpiringBatch(?StockBatch $batch): ?array
    {
        if (! $batch) {
            return null;
        }

        return [
            'batch_id' => $batch->id,
            'lot_number' => $batch->lot_number,
            'vials_left' => (int) ceil($batch->remaining_units / max(1, $batch->doses_per_vial)),
            'units_left' => $batch->remaining_units,
            'expiry_date' => $batch->expiry_date?->toDateString(),
        ];
    }

    private function formatHistoryRow(MedicineHistory $history, ?int $expiringBatchId): array
    {
        return [
            'id' => $history->id,
            'given_at' => $history->given_at?->toIso8601String(),
            'pet_name' => $history->animal?->name,
            'species' => $history->animal?->species,
            'owner_name' => $history->animal?->client?->name,
            'amount' => $history->amount,
            'unit' => $history->unit,
            'dose' => trim($history->amount . ' ' . $history->unit),
            'batch_lot_number' => $history->batch?->lot_number,
            'given_by' => $history->user?->name,
            'is_expiring_batch' => $history->batch?->id === $expiringBatchId,
        ];
    }
}
