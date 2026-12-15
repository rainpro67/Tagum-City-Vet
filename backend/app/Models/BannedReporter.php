<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannedReporter extends Model
{
    protected $fillable = [
        'name',
        'contact',
        'duration',
        'reason',
        'banned_until',
        'banned_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'banned_until' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function isCurrentlyActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->banned_until && $this->banned_until->isPast()) {
            return false;
        }

        return true;
    }
}
