<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLog extends Model
{
    protected $fillable = [
        'stock_item_id',
        'stock_batch_id',
        'action',
        'quantity_change',
        'animal_details',
        'owner_name',
        'given_by',
        'reason',
        'logged_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'logged_at' => 'datetime',
        ];
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }
}
