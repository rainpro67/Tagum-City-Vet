<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Animal extends Model
{
    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'client_id',
        'name',
        'type',
        'breed',
        'sex',
        'birth_date',
        'animal_group',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientRecord::class, 'client_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(AnimalService::class, 'animal_id');
    }
}
