<?php

namespace App\Console\Commands;

use App\Models\StockBatch;
use App\Models\StockItem;
use App\Services\StockItemLifecycle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupEmptyStockItems extends Command
{
    protected $signature = 'stocks:cleanup-empty-items';

    protected $description = 'Remove stock items with no active stock after confirmation';

    public function handle(StockItemLifecycle $lifecycle): int
    {
        $itemsWithNoStock = StockItem::query()
            ->whereNotIn('id', DB::table('stock_batches')
                ->select('stock_item_id')
                ->where('status', 'active')
                ->groupBy('stock_item_id')
                ->havingRaw('SUM(remaining_units) > 0'))
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($itemsWithNoStock->isEmpty()) {
            $this->info('No stock items with zero active stock were found.');

            return self::SUCCESS;
        }

        $itemsWithHistory = StockBatch::query()
            ->whereHas('history')
            ->distinct()
            ->pluck('stock_item_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->table(
            ['ID', 'Item', 'Cleanup action'],
            $itemsWithNoStock->map(fn (StockItem $item) => [
                $item->id,
                $item->name,
                in_array($item->id, $itemsWithHistory, true) ? 'Soft delete (history retained)' : 'Permanent delete',
            ])->all()
        );

        if (! $this->confirm('Remove these zero-stock items?', false)) {
            $this->comment('Cleanup cancelled. No changes were made.');

            return self::SUCCESS;
        }

        $removed = DB::transaction(function () use ($itemsWithNoStock, $lifecycle) {
            $results = [];
            foreach ($itemsWithNoStock as $item) {
                $result = $lifecycle->removeIfOutOfStock((int) $item->id, null);
                if ($result) {
                    $results[] = $result;
                }
            }

            return $results;
        });

        $this->info('Removed ' . count($removed) . ' zero-stock item(s).');

        return self::SUCCESS;
    }
}
