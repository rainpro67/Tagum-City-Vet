<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * List system users with optional search, role, and status filters.
     */
    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnlessAllowed($request, 'view')) {
            return $denied;
        }

        $query = User::query();

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(fn ($sub) => $sub->where('name', 'like', $like)->orWhere('email', 'like', $like));
        }

        if ($role = $request->string('role')->toString()) {
            if ($role !== 'all') {
                $query->where('role', $role);
            }
        }

        if ($status = $request->string('status')->toString()) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        $users = $query->orderBy('id')->get()->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'role_label' => $u->role_label,
            'status' => $u->status,
            'permissions' => $u->permissions ?? User::defaultPermissionsForRole($u->role),
            'last_login_at' => $u->last_login_at,
        ]);

        return response()->json(['data' => $users]);
    }

    /**
     * Invite/create a new staff user with role and granular permissions.
     */
    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnlessAllowed($request, 'inv')) {
            return $denied;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:head,vac,liv,cas,cus'],
            'password' => ['nullable', 'string', 'min:8'],
            'permissions' => ['nullable', 'array'],
        ]);

        if ($data['role'] === 'head' && $request->user()?->role !== 'head') {
            return response()->json(['message' => 'Only a head admin can create another head admin.'], 403);
        }

        $role = $data['role'];
        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password'] ?? Str::random(48)),
            'role' => $role,
            'role_label' => User::ROLES[$role],
            'status' => 'pending',
            'permissions' => $data['permissions'] ?? User::defaultPermissionsForRole($role),
        ]);

        AuditLogger::record($request->user(), 'Settings', 'Added pending user', $user->name, 'Pending account created; invitation email not sent');

        return response()->json(['data' => $user], 201);
    }

    /**
     * Update a user's name or email.
     */
    public function update(Request $request, User $user): JsonResponse
    {
        if ($denied = $this->denyUnlessAllowed($request, 'inv')) {
            return $denied;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
        ]);

        AuditLogger::record($request->user(), 'Settings', 'Updated user details', $user->name, $user->email);

        return response()->json(['data' => $user]);
    }

    /**
     * Update a user's role and granular per-page/per-program permissions.
     */
    public function updatePermissions(Request $request, User $user): JsonResponse
    {
        if ($denied = $this->denyUnlessAllowed($request, 'role')) {
            return $denied;
        }

        $data = $request->validate([
            'role' => ['required', 'in:head,vac,liv,cas,cus'],
            'permissions' => ['required', 'array'],
        ]);

        if ($data['role'] === 'head' && $request->user()?->role !== 'head') {
            return response()->json(['message' => 'Only a head admin can assign the head admin role.'], 403);
        }

        $oldRole = $user->role_label;
        $user->update([
            'role' => $data['role'],
            'role_label' => User::ROLES[$data['role']],
            'permissions' => $data['permissions'],
        ]);

        AuditLogger::record(
            $request->user(),
            'Settings',
            'Changed permissions',
            $user->name,
            "{$oldRole} → {$user->role_label}"
        );

        return response()->json(['data' => $user]);
    }

    /**
     * Enable, disable, or activate a user account.
     */
    public function updateStatus(Request $request, User $user): JsonResponse
    {
        if ($denied = $this->denyUnlessAllowed($request, 'off')) {
            return $denied;
        }

        $data = $request->validate([
            'status' => ['required', 'in:active,disabled,pending'],
        ]);

        if ($request->user()?->id === $user->id && $data['status'] === 'disabled') {
            return response()->json(['message' => 'You cannot deactivate your own signed-in account.'], 422);
        }

        $user->update(['status' => $data['status']]);
        if ($data['status'] === 'disabled') {
            $user->tokens()->delete();
        }

        AuditLogger::record(
            $request->user(),
            'Settings',
            $data['status'] === 'disabled' ? 'Disabled account' : 'Enabled account',
            $user->name,
            'Status set to ' . $data['status']
        );

        return response()->json(['data' => $user]);
    }

    /**
     * Set a new password without exposing it in audit records or API responses.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        if ($denied = $this->denyUnlessAllowed($request, 'off')) {
            return $denied;
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);
        $user->tokens()->delete();

        AuditLogger::record($request->user(), 'Settings', 'Reset user password', $user->name, 'Password reset by administrator');

        return response()->json(['ok' => true]);
    }

    /**
     * Delete a user account.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($denied = $this->denyUnlessAllowed($request, 'off')) {
            return $denied;
        }

        if ($request->user()?->id === $user->id) {
            return response()->json(['message' => 'You cannot remove your own signed-in account.'], 422);
        }

        $name = $user->name;
        $user->delete();
        AuditLogger::record($request->user(), 'Settings', 'Removed user', $name, 'Account deleted');

        return response()->json(['ok' => true]);
    }

    private function denyUnlessAllowed(Request $request, string $action): ?JsonResponse
    {
        $actor = $request->user();

        if (! $actor || ! $actor->hasPageActionPermission('us', $action)) {
            return response()->json(['message' => 'You are not authorized to manage users.'], 403);
        }

        return null;
    }
}
