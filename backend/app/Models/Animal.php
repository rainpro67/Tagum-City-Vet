<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Animal extends Model
{
    protected $fillable = [
        'client_id',
        'category',
        'animal_code',
        'name',
        'species',
        'breed',
        'sex',
        'birthday',
        'age_label',
        'color',
        'head_count',
        'is_castrated',
        'approval_status',
        'rejection_reason',
        'photo_url',
        'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'birthday' => 'date:Y-m-d',
            'registered_at' => 'date:Y-m-d',
            'is_castrated' => 'boolean',
            'head_count' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    public function getPhotoUrlAttribute(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (
            str_starts_with($value, 'http://')
            || str_starts_with($value, 'https://')
            || str_starts_with($value, '/api/')
            || str_starts_with($value, 'data:')
        ) {
            return $value;
        }

        return "/api/v1/animals/{$this->id}/photo";
    }
}
