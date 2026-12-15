<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRecord extends Model
{
    protected $fillable = [
        'program',
        'client_id',
        'animal_id',
        'event_id',
        'booking_id',
        'service_date',
        'treatment_type',
        'vaccine_or_drug',
        'batch_lot_no',
        'next_due_date',
        'handled_by',
        'technician',
        'remarks',
        'head_counts',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date:Y-m-d',
            'next_due_date' => 'date:Y-m-d',
            'head_counts' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
