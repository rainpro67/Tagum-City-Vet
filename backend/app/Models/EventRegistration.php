<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class EventRegistration extends Model
{
    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'event_id',
        'client_id',
        'status',
        'reason',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(FieldEvent::class, 'event_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientRecord::class, 'client_id');
    }

    public function animals(): BelongsToMany
    {
        return $this->belongsToMany(Animal::class, 'event_registration_animals')
            ->withPivot(['status', 'reason', 'completed_at'])
            ->withTimestamps();
    }
}
