<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $demoUser = User::factory()->create([
            'name' => 'デモ 太郎',
            'email' => 'demo@invoa.app',
            'company_name' => '合同会社デモワークス',
            'postal_code' => '150-0001',
            'address' => '東京都渋谷区神宮前1-2-3 デモビル4F',
            'phone' => '03-1234-5678',
        ]);

        $clients = Client::factory()
            ->count(6)
            ->for($demoUser)
            ->create();

        $statuses = [
            InvoiceStatus::Draft,
            InvoiceStatus::Sent,
            InvoiceStatus::Paid,
            InvoiceStatus::Paid,
            InvoiceStatus::Sent,
        ];

        $number = 1;
        foreach ($clients as $client) {
            foreach ([InvoiceType::Estimate, InvoiceType::Invoice] as $type) {
                $status = $statuses[array_rand($statuses)];
                $issueDate = now()->subDays(rand(1, 90));

                /** @var Invoice $invoice */
                $invoice = Invoice::factory()
                    ->for($demoUser)
                    ->for($client)
                    ->type($type)
                    ->status($status)
                    ->create([
                        'number' => sprintf('%s-%s-%04d', $type->numberPrefix(), $issueDate->format('Y'), $number++),
                        'issue_date' => $issueDate,
                        'due_date' => $type === InvoiceType::Invoice ? (clone $issueDate)->addDays(30) : null,
                    ]);

                InvoiceItem::factory()
                    ->for($invoice)
                    ->count(rand(1, 4))
                    ->create();

                $invoice->recalculateTotals();
            }
        }
    }
}
