<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingScheduleBlock extends Model
{
    protected $fillable = [
        'schedule_date',
        'time_slot',
        'is_blocked',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'schedule_date' => 'date:Y-m-d',
            'is_blocked' => 'boolean',
        ];
    }
}
