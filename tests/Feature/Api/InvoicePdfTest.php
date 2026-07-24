<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;

it('streams a pdf for an invoice owned by the user', function () {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();
    $invoice = Invoice::factory()->for($user)->for($client)->create();
    InvoiceItem::factory()->for($invoice)->count(2)->create();
    $invoice->recalculateTotals();

    $response = $this->actingAs($user)->get("/api/invoices/{$invoice->id}/pdf");

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
});

it('forbids downloading another user\'s invoice pdf', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $client = Client::factory()->for($other)->create();
    $invoice = Invoice::factory()->for($other)->for($client)->create();

    $response = $this->actingAs($user)->get("/api/invoices/{$invoice->id}/pdf");

    $response->assertForbidden();
});
