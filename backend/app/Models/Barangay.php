<?php

namespace App\Models;

use Database\Seeders\VrmsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Barangay extends Model
{
    protected $fillable = [
        'name',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * Return all Tagum City barangays with coordinates from the database.
     */
    public static function coordinateList(): Collection
    {
        $rows = static::query()->orderBy('name')->get();
        if ($rows->isNotEmpty()) {
            return $rows->map(fn (self $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'lat' => (float) $b->latitude,
                'lng' => (float) $b->longitude,
            ]);
        }

        return collect(VrmsSeeder::BARANGAYS);
    }
}
