<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingSchedule extends Model
{
    protected $primaryKey = 'schedule_date';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'schedule_date',
        'hours',
    ];

    protected function casts(): array
    {
        return [
            'hours' => 'array',
        ];
    }
}
