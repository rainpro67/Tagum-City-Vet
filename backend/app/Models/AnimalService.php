<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalService extends Model
{
    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'animal_id',
        'event_id',
        'registration_id',
        'kind',
        'service_name',
        'date_given',
        'next_due',
        'batch_no',
        'given_by',
    ];

    protected function casts(): array
    {
        return [
            'date_given' => 'date:Y-m-d',
            'next_due' => 'date:Y-m-d',
        ];
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'animal_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(FieldEvent::class, 'event_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'registration_id');
    }
}
