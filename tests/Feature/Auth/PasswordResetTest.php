<?php

use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// Forgot password
it('sends a reset code to a registered email', function () {
    Mail::fake();

    $user = User::factory()->create();

    $response = $this->postJson('/api/auth/forgot-password', ['email' => $user->email]);

    $response->assertOk();
    Mail::assertSent(OtpMail::class, fn ($mail) => $mail->type === 'password_reset');
    $this->assertDatabaseCount('otps', 1);
});

it('returns the same response for unregistered emails', function () {
    Mail::fake();

    $response = $this->postJson('/api/auth/forgot-password', ['email' => 'ghost@example.com']);

    $response->assertOk();
    Mail::assertNotSent(OtpMail::class);
});

it('rate limits forgot-password within 60 seconds', function () {
    Mail::fake();

    $user = User::factory()->create();
    Otp::generate($user->email, 'password_reset');

    $response = $this->postJson('/api/auth/forgot-password', ['email' => $user->email]);

    $response->assertStatus(429)
        ->assertJsonPath('message', 'Please wait before requesting a new code.');
});

it('requires a valid email for forgot-password', function () {
    $response = $this->postJson('/api/auth/forgot-password', ['email' => 'not-an-email']);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

// Reset password
it('resets password with a valid OTP', function () {
    Mail::fake();

    $user = User::factory()->create(['password' => bcrypt('old-password')]);
    $code = Otp::generate($user->email, 'password_reset');

    $response = $this->postJson('/api/auth/reset-password', [
        'email' => $user->email,
        'code' => $code,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Password reset successfully. Please sign in.');

    $this->assertDatabaseCount('otps', 0);
});

it('revokes all tokens after password reset', function () {
    Mail::fake();

    $user = User::factory()->create();
    $user->createToken('old-token');
    $code = Otp::generate($user->email, 'password_reset');

    $this->postJson('/api/auth/reset-password', [
        'email' => $user->email,
        'code' => $code,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('fails reset with an incorrect OTP', function () {
    $user = User::factory()->create();
    Otp::generate($user->email, 'password_reset');

    $response = $this->postJson('/api/auth/reset-password', [
        'email' => $user->email,
        'code' => '000000',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'Invalid or expired reset code.');
});

it('fails reset with an expired OTP', function () {
    $user = User::factory()->create();
    $code = Otp::generate($user->email, 'password_reset');

    Otp::where('email', $user->email)->update(['expires_at' => now()->subMinute()]);

    $response = $this->postJson('/api/auth/reset-password', [
        'email' => $user->email,
        'code' => $code,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'Invalid or expired reset code.');
});

it('fails reset when password confirmation does not match', function () {
    $user = User::factory()->create();
    $code = Otp::generate($user->email, 'password_reset');

    $response = $this->postJson('/api/auth/reset-password', [
        'email' => $user->email,
        'code' => $code,
        'password' => 'new-password',
        'password_confirmation' => 'different',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('requires all fields for reset-password', function (array $payload, string $field) {
    $response = $this->postJson('/api/auth/reset-password', $payload);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'missing email' => [['code' => '123456', 'password' => 'password', 'password_confirmation' => 'password'], 'email'],
    'missing code' => [['email' => 'a@b.com', 'password' => 'password', 'password_confirmation' => 'password'], 'code'],
    'missing password' => [['email' => 'a@b.com', 'code' => '123456'], 'password'],
]);
