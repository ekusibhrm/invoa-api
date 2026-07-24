<?php

use App\Models\User;

it('registers a new user and returns a token', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => '山田 太郎',
        'email' => 'yamada@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'company_name' => '山田商事',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.email', 'yamada@example.com')
        ->assertJsonStructure(['user', 'token']);

    $this->assertDatabaseHas('users', ['email' => 'yamada@example.com']);
});

it('rejects registration with a duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->postJson('/api/auth/register', [
        'name' => '田中 花子',
        'email' => 'taken@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('logs in with correct credentials', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $response = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertOk()->assertJsonStructure(['user', 'token']);
});

it('rejects login with incorrect credentials', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $response = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('returns the authenticated user via /api/auth/me', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson('/api/auth/me');

    $response->assertOk()->assertJsonPath('data.id', $user->id);
});

it('rejects unauthenticated access to protected routes', function () {
    $this->getJson('/api/auth/me')->assertUnauthorized();
});

it('updates the authenticated user profile', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->putJson('/api/auth/profile', [
        'name' => '更新 太郎',
        'company_name' => '更新商事',
    ]);

    $response->assertOk()->assertJsonPath('data.name', '更新 太郎');
    $this->assertDatabaseHas('users', ['id' => $user->id, 'company_name' => '更新商事']);
});

it('logs the user out by revoking the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")->postJson('/api/auth/logout');

    $response->assertNoContent();
    $this->assertDatabaseCount('personal_access_tokens', 0);
});
