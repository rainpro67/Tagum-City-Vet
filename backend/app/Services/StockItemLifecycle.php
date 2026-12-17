<?php

namespace App\Services;

use App\Models\MedicineHistory;
use App\Models\StockBatch;
use App\Models\StockItem;
use App\Models\StockLog;

class StockItemLifecycle
{
    public function removeIfOutOfStock(int $itemId, ?int $userId): ?array
    {
        $item = StockItem::query()->lockForUpdate()->findOrFail($itemId);
        $activeBatches = $item->batches()->where('status', 'active');

        if ((int) $activeBatches->sum('remaining_units') > 0) {
            return null;
        }

        $hasHistory = MedicineHistory::query()
            ->whereHas('batch', fn ($query) => $query->where('stock_item_id', $item->id))
            ->exists();

        if (! $hasHistory) {
            StockLog::where('stock_item_id', $item->id)->delete();
            $item->batches()->delete();
            $item->forceDelete();

            return ['id' => $item->id, 'name' => $item->name, 'mode' => 'hard'];
        }

        $activeBatches->update([
            'status' => 'depleted',
            'remaining_units' => 0,
        ]);
        StockLog::create([
            'stock_item_id' => $item->id,
            'stock_batch_id' => null,
            'user_id' => $userId,
            'action' => 'auto_removed',
            'quantity_change' => 0,
            'reason' => 'Stock reached 0',
            'logged_at' => now(),
        ]);
        $item->delete();

        return ['id' => $item->id, 'name' => $item->name, 'mode' => 'soft'];
    }
}
