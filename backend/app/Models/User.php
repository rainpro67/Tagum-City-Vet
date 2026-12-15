<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLES = [
        'head' => 'Head admin',
        'vac' => 'Vaccination admin',
        'liv' => 'Livestock admin',
        'cas' => 'Castration admin',
        'cus' => 'Custom role',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'role_label',
        'status',
        'permissions',
        'last_login_at',
        'otp_code',
        'otp_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'last_login_at' => 'datetime',
            'otp_expires_at' => 'datetime',
        ];
    }

    /**
     * Build the default page/program permission matrix for a standard role.
     */
    public static function defaultPermissionsForRole(string $role): array
    {
        $allPrograms = ['vac', 'liv', 'cas'];

        if ($role === 'head') {
            return [
                'dash' => ['pr' => $allPrograms, 'ac' => []],
                'map' => ['pr' => [], 'ac' => ['view', 'rep', 'print']],
                'inc' => ['pr' => [], 'ac' => ['view', 'add', 'handle', 'ban', 'del', 'print']],
                'bk' => ['pr' => $allPrograms, 'ac' => ['view', 'act', 'new', 'done', 'verify', 'sched']],
                'ev' => ['pr' => $allPrograms, 'ac' => ['view', 'reg', 'verify', 'edit', 'ctl']],
                'st' => ['pr' => $allPrograms, 'ac' => ['view', 'adj', 'req', 'disp', 'exp']],
                'rec' => ['pr' => $allPrograms, 'ac' => ['view', 'add', 'edit', 'del', 'appr']],
                'rp' => ['pr' => $allPrograms, 'ac' => ['view', 'exp', 'edit', 'del']],
                'au' => ['pr' => [], 'ac' => ['view', 'exp']],
                'us' => ['pr' => [], 'ac' => ['view', 'inv', 'role', 'off']],
            ];
        }

        if (in_array($role, ['vac', 'liv', 'cas'], true)) {
            $prog = [$role];

            return [
                'dash' => ['pr' => $prog, 'ac' => []],
                'map' => ['pr' => [], 'ac' => ['view', 'print']],
                'inc' => ['pr' => [], 'ac' => ['view', 'add', 'handle', 'print']],
                'bk' => ['pr' => $prog, 'ac' => ['view', 'act', 'new', 'done', 'verify']],
                'ev' => ['pr' => $prog, 'ac' => ['view', 'reg', 'verify', 'edit']],
                'st' => ['pr' => $prog, 'ac' => ['view', 'adj', 'req', 'exp']],
                'rec' => ['pr' => $prog, 'ac' => ['view', 'add', 'edit', 'appr']],
                'rp' => ['pr' => $prog, 'ac' => ['view', 'exp', 'edit']],
                'au' => ['pr' => [], 'ac' => []],
                'us' => ['pr' => [], 'ac' => []],
            ];
        }

        return [
            'dash' => ['pr' => [], 'ac' => []],
            'map' => ['pr' => [], 'ac' => ['view']],
            'inc' => ['pr' => [], 'ac' => ['view']],
            'bk' => ['pr' => [], 'ac' => []],
            'ev' => ['pr' => [], 'ac' => []],
            'st' => ['pr' => [], 'ac' => []],
            'rec' => ['pr' => [], 'ac' => []],
            'rp' => ['pr' => [], 'ac' => []],
            'au' => ['pr' => [], 'ac' => []],
            'us' => ['pr' => [], 'ac' => []],
        ];
    }

    public function hasPageActionPermission(string $page, string $action): bool
    {
        if ($this->role === 'head') {
            return true;
        }

        $permissions = $this->permissions ?? self::defaultPermissionsForRole($this->role);
        $pagePermissions = $permissions[$page] ?? null;
        $actions = is_array($pagePermissions) ? ($pagePermissions['ac'] ?? []) : [];

        return is_array($actions) && in_array($action, $actions, true);
    }
}
