<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBatch extends Model
{
    protected $fillable = [
        'stock_item_id',
        'lot_number',
        'source',
        'expiry_date',
        'vials',
        'doses_per_vial',
        'total_units',
        'remaining_units',
        'status',
        'disposal_reason',
        'disposed_at',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date:Y-m-d',
            'disposed_at' => 'datetime',
            'vials' => 'integer',
            'doses_per_vial' => 'integer',
            'total_units' => 'integer',
            'remaining_units' => 'integer',
        ];
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }
}
