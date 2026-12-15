<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Step 1: Verify credentials and issue a 6-digit OTP challenge.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [strtolower($data['email'])])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            AuditLogger::record(
                null,
                'Dashboard',
                'Failed sign-in',
                'Office Portal',
                'Rejected sign-in attempt.'
            );

            return response()->json(['ok' => false, 'error' => 'invalid_credentials', 'message' => 'Incorrect email or password.'], 401);
        }

        if ($user->status === 'disabled') {
            AuditLogger::record(
                null,
                'Dashboard',
                'Failed sign-in',
                'Office Portal',
                'Rejected sign-in attempt for a disabled account.'
            );

            return response()->json(['ok' => false, 'error' => 'disabled', 'message' => 'Your account has been disabled. Contact your administrator.'], 403);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        $payload = [
            'ok' => true,
            'email' => $user->email,
            'expires_in' => 300,
        ];

        // Expose OTP in local/dev environments so the team can test without configuring SMTP.
        if (app()->environment('local', 'testing')) {
            $payload['demo_otp'] = $otp;
        }

        return response()->json($payload);
    }

    /**
     * Step 2: Verify the 6-digit OTP and issue a Sanctum bearer token.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [strtolower($data['email'])])->first();

        if (! $user || ! $user->otp_code) {
            return response()->json(['ok' => false, 'error' => 'invalid_code', 'message' => 'That code isn’t right. Try again.'], 422);
        }

        if ($user->otp_expires_at && $user->otp_expires_at->isPast()) {
            return response()->json(['ok' => false, 'error' => 'expired', 'message' => 'This code has expired. Request a new one.'], 422);
        }

        if ($user->otp_code !== $data['code']) {
            return response()->json(['ok' => false, 'error' => 'invalid_code', 'message' => 'That code isn’t right. Try again.'], 422);
        }

        $user->update([
            'otp_code' => null,
            'otp_expires_at' => null,
            'status' => $user->status === 'pending' ? 'active' : $user->status,
            'last_login_at' => now(),
        ]);

        $token = $user->createToken('vrms-portal')->plainTextToken;
        AuditLogger::record($user, 'Dashboard', 'Signed in', 'Office Portal', 'Signed in successfully');

        return response()->json([
            'ok' => true,
            'token' => $token,
            'user' => $this->serializeUser($user),
        ]);
    }

    /**
     * Re-issue a fresh 6-digit OTP for an active login challenge.
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [strtolower($data['email'])])->first();

        if (! $user) {
            return response()->json(['ok' => false, 'message' => 'Account not found.'], 404);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        $payload = ['ok' => true, 'expires_in' => 300];
        if (app()->environment('local', 'testing')) {
            $payload['demo_otp'] = $otp;
        }

        return response()->json($payload);
    }

    /**
     * Return the currently authenticated user profile and permissions.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->serializeUser($request->user())]);
    }

    /**
     * Revoke the active Sanctum token and record the sign-out in the audit log.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            AuditLogger::record($user, 'Dashboard', 'Signed out', 'Office Portal', 'Signed out');
            $user->currentAccessToken()?->delete();
        }

        return response()->json(['ok' => true]);
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->role_label,
            'status' => $user->status,
            'permissions' => $user->permissions ?? User::defaultPermissionsForRole($user->role),
        ];
    }
}
