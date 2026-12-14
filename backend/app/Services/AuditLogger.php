<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    /**
     * Record a user action in the audit log.
     */
    public static function record(
        ?User $user,
        string $area,
        string $action,
        ?string $target = null,
        ?string $details = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $user?->id,
            'actor_name' => $user?->name ?? 'System',
            'actor_role' => $user?->role_label ?? 'Head admin',
            'area' => $area,
            'action' => $action,
            'target' => $target,
            'details' => $details,
            'logged_at' => now(),
        ]);
    }
}
