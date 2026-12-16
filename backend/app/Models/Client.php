<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'client_code',
        'name',
        'contact',
        'barangay',
        'address',
        'sex',
        'birthday',
        'registered_at',
        'status',
        'is_banned',
        'ban_reason',
    ];

    protected function casts(): array
    {
        return [
            'birthday' => 'date:Y-m-d',
            'registered_at' => 'date:Y-m-d',
            'is_banned' => 'boolean',
        ];
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }
}
