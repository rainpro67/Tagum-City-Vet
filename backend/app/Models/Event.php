<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'event_code',
        'program',
        'title',
        'status',
        'event_date',
        'time_window',
        'location',
        'barangay',
        'veterinarian',
        'technician',
        'medicine_lot_no',
        'medicine_type',
        'medicine_source',
        'medicine_expiry',
        'reason',
        'slots',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date:Y-m-d',
            'medicine_expiry' => 'date:Y-m-d',
            'slots' => 'integer',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }
}
