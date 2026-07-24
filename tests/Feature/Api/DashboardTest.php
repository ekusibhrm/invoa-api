<?php

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;

it('returns aggregated dashboard stats for the authenticated user', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    Invoice::factory()->for($user)->for($client)->type(InvoiceType::Invoice)->status(InvoiceStatus::Paid)->create(['total' => 100000]);
    Invoice::factory()->for($user)->for($client)->type(InvoiceType::Invoice)->status(InvoiceStatus::Sent)->create(['total' => 50000]);
    Invoice::factory()->for($user)->for($client)->status(InvoiceStatus::Draft)->create();

    $response = $this->actingAs($user)->getJson('/api/dashboard');

    $response->assertOk();
    $response->assertJsonPath('stats.paid_total', 100000);
    $response->assertJsonPath('stats.outstanding_total', 50000);
    $response->assertJsonPath('stats.draft_count', 1);
    $response->assertJsonPath('stats.client_count', 1);
});
