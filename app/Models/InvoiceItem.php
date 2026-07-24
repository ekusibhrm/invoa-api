<?php

namespace App\Models;

use Database\Factories\InvoiceItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 見積書・請求書の明細行（品目）を表すモデル。
 *
 * amount（金額）は保存時に quantity × unit_price から自動計算されるため、
 * fillableには含めずアプリケーション側から直接指定できないようにしている。
 */
#[Fillable(['name', 'unit', 'quantity', 'unit_price', 'sort_order'])]
class InvoiceItem extends Model
{
    /** @use HasFactory<InvoiceItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'integer',
            'amount' => 'integer',
        ];
    }

    /**
     * 保存直前に数量×単価から金額を自動計算する。
     *
     * これにより呼び出し側は amount を意識せずに quantity/unit_price
     * だけを設定すればよい。
     */
    protected static function booted(): void
    {
        static::saving(function (InvoiceItem $item): void {
            $item->amount = (int) round((float) $item->quantity * $item->unit_price);
        });
    }

    /**
     * この明細行が属する見積書・請求書。
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
