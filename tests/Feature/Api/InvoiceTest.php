<?php

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;

function invoicePayload(int $clientId, array $overrides = []): array
{
    return array_merge([
        'client_id' => $clientId,
        'type' => 'invoice',
        'status' => 'draft',
        'subject' => 'テスト請求',
        'issue_date' => '2026-07-01',
        'due_date' => '2026-07-31',
        'tax_rate' => 10,
        'items' => [
            ['name' => '作業A', 'unit' => '式', 'quantity' => 2, 'unit_price' => 10000],
            ['name' => '作業B', 'unit' => '時間', 'quantity' => 3, 'unit_price' => 5000],
        ],
    ], $overrides);
}

it('creates an invoice with items and computes totals', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    $response = $this->actingAs($user)->postJson('/api/invoices', invoicePayload($client->id));

    $response->assertCreated();
    $response->assertJsonPath('data.subtotal', 35000);
    $response->assertJsonPath('data.tax_amount', 3500);
    $response->assertJsonPath('data.total', 38500);
    $response->assertJsonCount(2, 'data.items');
});

it('generates a sequential number scoped by type and year', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    $this->actingAs($user)->postJson('/api/invoices', invoicePayload($client->id, ['type' => 'estimate']));
    $response = $this->actingAs($user)->postJson('/api/invoices', invoicePayload($client->id, ['type' => 'estimate']));

    $response->assertJsonPath('data.number', 'EST-'.now()->format('Y').'-0002');
});

it('generates a non-colliding number when existing numbers have gaps', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    Invoice::factory()->for($user)->for($client)->type(InvoiceType::Estimate)->create([
        'number' => 'EST-'.now()->format('Y').'-0007',
    ]);

    $response = $this->actingAs($user)->postJson('/api/invoices', invoicePayload($client->id, ['type' => 'estimate']));

    $response->assertCreated();
    $response->assertJsonPath('data.number', 'EST-'.now()->format('Y').'-0008');
});

it('rejects creating an invoice for another user\'s client', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->for($other)->create();

    $response = $this->actingAs($user)->postJson('/api/invoices', invoicePayload($client->id));

    $response->assertUnprocessable()->assertJsonValidationErrors('client_id');
});

it('rejects creating an invoice without items', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    $response = $this->actingAs($user)->postJson('/api/invoices', invoicePayload($client->id, ['items' => []]));

    $response->assertUnprocessable()->assertJsonValidationErrors('items');
});

it('filters invoices by type and status', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    Invoice::factory()->for($user)->for($client)->type(InvoiceType::Estimate)->status(InvoiceStatus::Draft)->create();
    Invoice::factory()->for($user)->for($client)->type(InvoiceType::Invoice)->status(InvoiceStatus::Paid)->create();

    $response = $this->actingAs($user)->getJson('/api/invoices?type=invoice&status=paid');

    $response->assertOk()->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.type', 'invoice');
});

it('recalculates totals when items are replaced on update', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    $created = $this->actingAs($user)->postJson('/api/invoices', invoicePayload($client->id));
    $invoiceId = $created->json('data.id');

    $response = $this->actingAs($user)->putJson("/api/invoices/{$invoiceId}", invoicePayload($client->id, [
        'items' => [
            ['name' => '差し替え作業', 'unit' => '式', 'quantity' => 1, 'unit_price' => 100000],
        ],
    ]));

    $response->assertOk();
    $response->assertJsonPath('data.subtotal', 100000);
    $response->assertJsonPath('data.tax_amount', 10000);
    $response->assertJsonPath('data.total', 110000);
    $response->assertJsonCount(1, 'data.items');
    $this->assertDatabaseCount('invoice_items', 1);
});

it('forbids viewing another user\'s invoice', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->for($other)->create();
    $invoice = Invoice::factory()->for($other)->for($client)->create();

    $response = $this->actingAs($user)->getJson("/api/invoices/{$invoice->id}");

    $response->assertForbidden();
});

it('deletes an invoice owned by the user', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();
    $invoice = Invoice::factory()->for($user)->for($client)->create();

    $response = $this->actingAs($user)->deleteJson("/api/invoices/{$invoice->id}");

    $response->assertNoContent();
    $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
});
