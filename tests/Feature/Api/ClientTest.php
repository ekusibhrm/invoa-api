<?php

use App\Models\Client;
use App\Models\User;

it('lists only the authenticated user\'s clients', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Client::factory()->for($user)->count(3)->create();
    Client::factory()->for($other)->count(2)->create();

    $response = $this->actingAs($user)->getJson('/api/clients');

    $response->assertOk()->assertJsonCount(3, 'data');
});

it('creates a client for the authenticated user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/clients', [
        'name' => '株式会社サンプル',
        'contact_name' => '担当 太郎',
        'email' => 'contact@sample.co.jp',
    ]);

    $response->assertCreated()->assertJsonPath('data.name', '株式会社サンプル');
    $this->assertDatabaseHas('clients', ['name' => '株式会社サンプル', 'user_id' => $user->id]);
});

it('rejects creating a client without a name', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/clients', []);

    $response->assertUnprocessable()->assertJsonValidationErrors('name');
});

it('shows a single client owned by the user', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    $response = $this->actingAs($user)->getJson("/api/clients/{$client->id}");

    $response->assertOk()->assertJsonPath('data.id', $client->id);
});

it('forbids viewing another user\'s client', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->for($other)->create();

    $response = $this->actingAs($user)->getJson("/api/clients/{$client->id}");

    $response->assertForbidden();
});

it('updates a client owned by the user', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create(['name' => '旧名称']);

    $response = $this->actingAs($user)->putJson("/api/clients/{$client->id}", [
        'name' => '新名称',
    ]);

    $response->assertOk()->assertJsonPath('data.name', '新名称');
});

it('forbids updating another user\'s client', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->for($other)->create();

    $response = $this->actingAs($user)->putJson("/api/clients/{$client->id}", ['name' => '乗っ取り']);

    $response->assertForbidden();
});

it('deletes a client owned by the user', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    $response = $this->actingAs($user)->deleteJson("/api/clients/{$client->id}");

    $response->assertNoContent();
    $this->assertDatabaseMissing('clients', ['id' => $client->id]);
});

it('forbids deleting another user\'s client', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->for($other)->create();

    $response = $this->actingAs($user)->deleteJson("/api/clients/{$client->id}");

    $response->assertForbidden();
    $this->assertDatabaseHas('clients', ['id' => $client->id]);
});
