<?php

use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// Email verification
it('verifies email with correct OTP and returns a token', function () {
    Mail::fake();

    $user = User::factory()->unverified()->create();
    $code = Otp::generate($user->email, 'email_verification');

    $response = $this->postJson('/api/auth/verify-email', [
        'email' => $user->email,
        'code' => $code,
    ]);

    $response->assertOk()
        ->assertJsonStructure(['user', 'token'])
        ->assertJsonPath('user.email', $user->email);

    $this->assertNotNull($user->fresh()->email_verified_at);
    $this->assertDatabaseCount('otps', 0);
    $this->assertDatabaseCount('personal_access_tokens', 1);
});

it('fails verification with an incorrect OTP', function () {
    $user = User::factory()->unverified()->create();
    Otp::generate($user->email, 'email_verification');

    $response = $this->postJson('/api/auth/verify-email', [
        'email' => $user->email,
        'code' => '000000',
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'Invalid or expired verification code.');

    $this->assertNull($user->fresh()->email_verified_at);
});

it('fails verification with an expired OTP', function () {
    $user = User::factory()->unverified()->create();
    $code = Otp::generate($user->email, 'email_verification');

    Otp::where('email', $user->email)->update(['expires_at' => now()->subMinute()]);

    $response = $this->postJson('/api/auth/verify-email', [
        'email' => $user->email,
        'code' => $code,
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'Invalid or expired verification code.');
});

it('requires email and a 6-digit code', function (array $payload, string $field) {
    $response = $this->postJson('/api/auth/verify-email', $payload);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'missing email' => [['code' => '123456'], 'email'],
    'missing code' => [['email' => 'a@b.com'], 'code'],
    'code not 6 digits' => [['email' => 'a@b.com', 'code' => '123'], 'code'],
    'code not numeric' => [['email' => 'a@b.com', 'code' => 'abcdef'], 'code'],
]);

// Resend verification
it('resends a verification code', function () {
    Mail::fake();

    $user = User::factory()->unverified()->create();
    Otp::generate($user->email, 'email_verification');

    // Simulate 61 seconds passing so resend is allowed
    Otp::where('email', $user->email)->update(['created_at' => now()->subSeconds(61)]);

    $response = $this->postJson('/api/auth/resend-verification', ['email' => $user->email]);

    $response->assertOk()
        ->assertJsonPath('message', 'A new verification code has been sent.');

    Mail::assertSent(OtpMail::class, fn ($mail) => $mail->type === 'email_verification');
});

it('rate limits resend within 60 seconds', function () {
    Mail::fake();

    $user = User::factory()->unverified()->create();
    Otp::generate($user->email, 'email_verification');

    $response = $this->postJson('/api/auth/resend-verification', ['email' => $user->email]);

    $response->assertStatus(429)
        ->assertJsonPath('message', 'Please wait before requesting a new code.');
});

it('silently ignores resend for already-verified or non-existent emails', function () {
    $response = $this->postJson('/api/auth/resend-verification', ['email' => 'ghost@example.com']);

    $response->assertOk();
});

// Registration sends OTP, no token
it('register sends a verification email and returns no token', function () {
    Mail::fake();

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure(['user'])
        ->assertJsonMissingPath('token');

    Mail::assertSent(OtpMail::class, fn ($mail) => $mail->type === 'email_verification');
    $this->assertDatabaseCount('otps', 1);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

// Login blocks unverified users
it('login returns 403 for unverified email', function () {
    $user = User::factory()->unverified()->create(['password' => bcrypt('secret')]);

    $response = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'secret',
    ]);

    $response->assertForbidden()
        ->assertJsonPath('email', $user->email);
});

it('login succeeds for a verified user', function () {
    $user = User::factory()->create(['password' => bcrypt('secret')]);

    $response = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'secret',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['user', 'token']);
});
