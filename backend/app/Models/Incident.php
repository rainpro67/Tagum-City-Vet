<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    public const TYPES = [
        0 => 'Stray animals',
        1 => 'Sick / dead animal',
        2 => 'Animal bite',
        3 => 'Suspected outbreak',
        4 => 'Other',
    ];

    protected $fillable = [
        'incident_no',
        'incident_date',
        'incident_time',
        'reporter_name',
        'contact',
        'purok',
        'barangay',
        'type_index',
        'type_label',
        'animal',
        'specific_details',
        'landmark',
        'details',
        'action_taken',
        'status',
        'acknowledged_at',
        'resolved_at',
        'latitude',
        'longitude',
        'on_map',
        'photos',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date:Y-m-d',
            'type_index' => 'integer',
            'status' => 'integer',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'on_map' => 'boolean',
            'photos' => 'array',
        ];
    }
}
