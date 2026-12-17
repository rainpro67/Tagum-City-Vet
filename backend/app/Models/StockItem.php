<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'category',
        'program',
        'unit',
        'low_stock_threshold',
    ];

    protected function casts(): array
    {
        return [
            'low_stock_threshold' => 'integer',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(StockLog::class);
    }
}
