<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FieldEvent extends Model
{
    protected $table = 'events';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'type',
        'program',
        'event_date',
        'start_time',
        'end_time',
        'location',
        'barangay',
        'max_registrants',
        'veterinarian',
        'medicine',
        'lot_no',
        'lot_type',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date:Y-m-d',
            'max_registrants' => 'integer',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class, 'event_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(AnimalService::class, 'event_id');
    }
}
