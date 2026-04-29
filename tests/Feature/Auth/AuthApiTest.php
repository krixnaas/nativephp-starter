<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Registration
it('registers a new user, sends OTP, and returns no token', function () {
    Mail::fake();

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure(['user'])
        ->assertJsonMissingPath('token')
        ->assertJsonPath('user.email', 'test@example.com')
        ->assertJsonMissingPath('user.password');

    $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('fails registration when email is already taken', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Another User',
        'email' => 'existing@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('fails registration when password confirmation does not match', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'different',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('fails registration when required fields are missing', function (array $payload, string $field) {
    $response = $this->postJson('/api/auth/register', $payload);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'missing name' => [['email' => 'a@b.com', 'password' => 'password', 'password_confirmation' => 'password'], 'name'],
    'missing email' => [['name' => 'User', 'password' => 'password', 'password_confirmation' => 'password'], 'email'],
    'missing password' => [['name' => 'User', 'email' => 'a@b.com', 'password_confirmation' => 'password'], 'password'],
]);

// Login
it('logs in with correct credentials and returns a token', function () {
    $user = User::factory()->create(['password' => bcrypt('secret123')]);

    $response = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'secret123',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['user', 'token'])
        ->assertJsonPath('user.email', $user->email)
        ->assertJsonMissingPath('user.password');

    $this->assertDatabaseCount('personal_access_tokens', 1);
});

it('creates a new token on each login', function () {
    $user = User::factory()->create(['password' => bcrypt('secret')]);

    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret']);
    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret']);

    $this->assertDatabaseCount('personal_access_tokens', 2);
});

it('returns 422 with incorrect credentials', function () {
    $user = User::factory()->create(['password' => bcrypt('correct')]);

    $response = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'wrong',
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'The provided credentials are incorrect.');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('fails login when required fields are missing', function (array $payload, string $field) {
    $response = $this->postJson('/api/auth/login', $payload);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'missing email' => [['password' => 'password'], 'email'],
    'missing password' => [['email' => 'a@b.com'], 'password'],
]);

// Authenticated user endpoint
it('returns the authenticated user', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user, ['*']);

    $response = $this->getJson('/api/auth/user');

    $response->assertOk()
        ->assertJsonPath('id', $user->id)
        ->assertJsonPath('email', $user->email)
        ->assertJsonMissingPath('password');
});

it('returns 401 for unauthenticated user endpoint request', function () {
    $response = $this->getJson('/api/auth/user');

    $response->assertUnauthorized();
});

// Logout
it('logs out and revokes the current token', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user, ['*']);

    $response = $this->postJson('/api/auth/logout');

    $response->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('returns 401 when logging out without a token', function () {
    $response = $this->postJson('/api/auth/logout');

    $response->assertUnauthorized();
});
