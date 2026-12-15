<?php

namespace Tests\Feature;

use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_login_verify_otp_and_access_profile(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'vet@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'head_admin',
            'programs' => ['vaccination'],
            'status' => 'Active',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'vet@example.com',
            'password' => 'Password123!',
            'remember' => false,
        ])->assertOk()
            ->assertJsonPath('email', 'vet@example.com')
            ->assertJsonPath('expiresInSeconds', 300);

        $code = null;
        Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $storedOtp = DB::table('login_otps')->where('email', 'vet@example.com')->first();
        $this->assertNotNull($storedOtp);
        $this->assertTrue(Hash::check($code, $storedOtp->code));

        $response = $this->postJson('/api/auth/verify-otp', [
            'email' => 'vet@example.com',
            'code' => $code,
            'remember' => false,
        ])->assertOk()
            ->assertJsonPath('user.id', (string) $user->id)
            ->assertJsonPath('user.role', 'head_admin')
            ->assertJsonPath('user.programs.0', 'vaccination');

        $this->withToken($response->json('token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'vet@example.com');
    }

    public function test_invalid_password_does_not_create_an_otp(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'vet@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'vet@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('login_otps', 0);
        Mail::assertNothingSent();
    }
}
