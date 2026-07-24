<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomElement([1, 1, 1, 2, 3]);
        $unitPrice = fake()->randomElement([30000, 50000, 80000, 100000, 150000, 200000]);

        return [
            'invoice_id' => Invoice::factory(),
            'name' => fake()->randomElement([
                '要件定義・設計', 'フロントエンド実装', 'バックエンド実装',
                'デザイン制作', 'テスト・QA', '保守運用(月額)', 'ディレクション費用',
            ]),
            'unit' => fake()->randomElement(['式', '時間', 'か月']),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'amount' => $quantity * $unitPrice,
            'sort_order' => 0,
        ];
    }
}
