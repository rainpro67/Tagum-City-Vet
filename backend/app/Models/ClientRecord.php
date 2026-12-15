<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientRecord extends Model
{
    protected $table = 'clients';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'contact',
        'address',
        'purok',
        'barangay',
        'gender',
        'date_of_birth',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class, 'client_id');
    }
}
