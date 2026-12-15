<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'programs',
        'custom_permissions',
        'status',
        'last_active_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'programs' => 'array',
            'custom_permissions' => 'array',
            'last_active_at' => 'datetime',
        ];
    }

    public function hasEventPermission(string $permission): bool
    {
        $customPermissions = $this->custom_permissions;
        if (is_array($customPermissions) && $customPermissions !== []) {
            return in_array($permission, $customPermissions, true);
        }

        $permissions = match ($this->role) {
            'head_admin', 'vaccination_admin', 'livestock_admin', 'castration_admin' => [
                'events.view',
                'events.create',
                'events.manage',
                'events.verify',
            ],
            'encoder' => ['events.view', 'events.verify'],
            default => [],
        };

        return in_array($permission, $permissions, true);
    }
}
