<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Throwable;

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
        if (! Schema::hasTable('audit_logs')) {
            return new AuditLog([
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

        try {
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
        } catch (Throwable $exception) {
            report($exception);

            return new AuditLog([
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
}
