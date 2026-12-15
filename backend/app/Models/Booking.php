<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'id',
        'client_id',
        'client_name',
        'booking_where',
        'location',
        'service',
        'booking_date',
        'booking_hour',
        'lot_no',
        'status',
        'contact',
        'address',
        'reason',
        'cancelled_by',
        'notes',
        'animals',
    ];

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'booking_date' => 'date:Y-m-d',
            'animals' => 'array',
        ];
    }
}
