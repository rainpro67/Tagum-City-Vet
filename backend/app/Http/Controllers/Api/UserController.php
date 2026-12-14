<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * List system users with optional search, role, and status filters.
     */
    public function index(Request $request): JsonResponse
    {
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:head,vac,liv,cas,cus'],
            'password' => ['nullable', 'string', 'min:8'],
            'permissions' => ['nullable', 'array'],
        ]);

        $role = $data['role'];
        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password'] ?? 'Admin@12345'),
            'role' => $role,
            'role_label' => User::ROLES[$role],
            'status' => 'pending',
            'permissions' => $data['permissions'] ?? User::defaultPermissionsForRole($role),
        ]);

        AuditLogger::record($request->user(), 'Settings', 'Invited user', $user->name, $user->role_label . ' · invite sent');

        return response()->json(['data' => $user], 201);
    }

    /**
     * Update a user's name or email.
     */
    public function update(Request $request, User $user): JsonResponse
    {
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
        $data = $request->validate([
            'role' => ['required', 'in:head,vac,liv,cas,cus'],
            'permissions' => ['required', 'array'],
        ]);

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
        $data = $request->validate([
            'status' => ['required', 'in:active,disabled,pending'],
        ]);

        $user->update(['status' => $data['status']]);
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
     * Delete a user account.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()?->id === $user->id) {
            return response()->json(['message' => 'You cannot remove your own signed-in account.'], 422);
        }

        $name = $user->name;
        $user->delete();
        AuditLogger::record($request->user(), 'Settings', 'Removed user', $name, 'Account deleted');

        return response()->json(['ok' => true]);
    }
}
