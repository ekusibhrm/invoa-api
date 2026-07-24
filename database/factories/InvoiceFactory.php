<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(InvoiceType::cases());
        $issueDate = fake()->dateTimeBetween('-3 months', 'now');

        return [
            'user_id' => User::factory(),
            'client_id' => Client::factory(),
            'number' => sprintf('%s-%s-%04d', $type->numberPrefix(), $issueDate->format('Y'), fake()->unique()->numberBetween(1, 9999)),
            'type' => $type,
            'status' => fake()->randomElement(InvoiceStatus::cases()),
            'subject' => fake()->randomElement([
                'Webサイト制作費用', 'システム保守運用費用', 'ロゴデザイン制作費用',
                '業務システム開発費用', 'コンサルティング費用', 'ランディングページ制作費用',
            ]),
            'issue_date' => $issueDate,
            'due_date' => $type === InvoiceType::Invoice
                ? (clone $issueDate)->modify('+30 days')
                : null,
            'tax_rate' => 10.00,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function type(InvoiceType $type): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => $type,
            'number' => sprintf('%s-%s-%04d', $type->numberPrefix(), now()->year, fake()->unique()->numberBetween(1, 9999)),
        ]);
    }

    public function status(InvoiceStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
