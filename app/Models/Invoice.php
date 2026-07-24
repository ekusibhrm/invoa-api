<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 見積書・請求書を表すモデル。
 *
 * {@see InvoiceType} により見積書／請求書のどちらかを表し、
 * {@see InvoiceStatus} で下書き・送付済み・成立/入金済み・失効/取消の
 * ステータスを管理する。小計・税額・合計は明細（{@see InvoiceItem}）から
 * {@see self::recalculateTotals()} によって都度再計算される非正規化カラム。
 */
#[Fillable([
    'client_id', 'number', 'type', 'status', 'subject',
    'issue_date', 'due_date', 'tax_rate', 'notes',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'status' => InvoiceStatus::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'tax_rate' => 'decimal:2',
            'subtotal' => 'integer',
            'tax_amount' => 'integer',
            'total' => 'integer',
        ];
    }

    /**
     * この見積書・請求書を発行した事業者。
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * この見積書・請求書の宛先クライアント。
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * 明細行一覧（表示順でソート済み）。
     *
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    /**
     * 明細の金額から小計・税額・合計を再計算して保存する。
     *
     * 明細を作成・更新・削除した直後に必ず呼び出すことで、
     * 非正規化されたsubtotal/tax_amount/totalカラムを最新の状態に保つ。
     */
    public function recalculateTotals(): void
    {
        $subtotal = (int) $this->items()->sum('amount');
        $taxAmount = (int) round($subtotal * ((float) $this->tax_rate / 100));

        $this->forceFill([
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total' => $subtotal + $taxAmount,
        ])->save();
    }
}
