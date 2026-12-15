<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const OTP_EXPIRY_SECONDS = 300;

    private const OTP_RESEND_SECONDS = 30;

    private const OTP_MAX_ATTEMPTS = 5;

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email address or password.'],
            ])->status(401);
        }

        if (strtolower($user->status) !== 'active') {
            return response()->json([
                'message' => 'This account is disabled. Please contact your Head admin.',
            ], 403);
        }

        $this->sendOtp($email);

        return response()->json([
            'email' => $user->email,
            'expiresInSeconds' => self::OTP_EXPIRY_SECONDS,
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $otp = DB::table('login_otps')->where('email', $email)->first();

        if (! $otp || now()->greaterThanOrEqualTo($otp->expires_at)) {
            DB::table('login_otps')->where('email', $email)->delete();

            throw ValidationException::withMessages([
                'code' => ['The verification code has expired. Request a new code.'],
            ]);
        }

        if ($otp->attempts >= self::OTP_MAX_ATTEMPTS) {
            DB::table('login_otps')->where('email', $email)->delete();

            throw ValidationException::withMessages([
                'code' => ['Too many incorrect attempts. Request a new code.'],
            ]);
        }

        if (! Hash::check($validated['code'], $otp->code)) {
            DB::table('login_otps')->where('id', $otp->id)->increment('attempts');

            throw ValidationException::withMessages([
                'code' => ['Incorrect 6-digit verification code.'],
            ]);
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        DB::table('login_otps')->where('email', $email)->delete();

        if (! $user || strtolower($user->status) !== 'active') {
            throw ValidationException::withMessages([
                'email' => ['This account is unavailable. Contact your Head admin.'],
            ]);
        }

        $remember = (bool) ($validated['remember'] ?? false);
        $expiresAt = now()->addSeconds($remember ? 30 * 86400 : 8 * 3600);
        $token = $user->createToken('web', ['*'], $expiresAt);
        $user->forceFill(['last_active_at' => now()])->save();

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => $this->userPayload($user),
        ]);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $otp = DB::table('login_otps')->where('email', $email)->first();

        if (! $otp) {
            throw ValidationException::withMessages([
                'email' => ['Verification session expired. Request a new code.'],
            ]);
        }

        if (now()->diffInSeconds($otp->created_at) < self::OTP_RESEND_SECONDS) {
            return response()->json([
                'message' => 'Please wait before requesting another code.',
            ], 429);
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user || strtolower($user->status) !== 'active') {
            DB::table('login_otps')->where('email', $email)->delete();

            throw ValidationException::withMessages([
                'email' => ['Verification session expired. Request a new code.'],
            ]);
        }

        $this->sendOtp($email);

        return response()->json([
            'email' => $user->email,
            'expiresInSeconds' => self::OTP_EXPIRY_SECONDS,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->forceFill(['name' => $validated['name']])->save();

        return response()->json([
            'user' => $this->userPayload($request->user()->refresh()),
        ]);
    }

    private function sendOtp(string $email): void
    {
        $code = (string) random_int(100000, 999999);

        DB::table('login_otps')->updateOrInsert(
            ['email' => $email],
            [
                'code' => Hash::make($code),
                'expires_at' => now()->addSeconds(self::OTP_EXPIRY_SECONDS),
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        Mail::to($email)->send(new LoginOtpMail($code));
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => (string) $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'programs' => $user->programs ?? [],
            'customPermissions' => $user->custom_permissions,
            'status' => $user->status,
            'lastActiveAt' => $user->last_active_at?->toISOString(),
        ];
    }
}
