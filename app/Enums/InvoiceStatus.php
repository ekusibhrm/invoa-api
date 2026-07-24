<?php

namespace App\Enums;

/**
 * 見積書・請求書の進行ステータス。
 *
 * PaidとVoidは見積書と請求書で意味合いが異なる（例: Paidは見積書では
 * 「成立」、請求書では「入金済み」）ため、ラベルは{@see self::labelFor()}で
 * 対象のInvoiceTypeごとに出し分ける。
 */
enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Paid = 'paid';
    case Void = 'void';

    /**
     * 見積書・請求書の種別に応じた日本語ラベルを返す。
     */
    public function labelFor(InvoiceType $type): string
    {
        if ($type === InvoiceType::Estimate) {
            return match ($this) {
                self::Draft => '下書き',
                self::Sent => '送付済み',
                self::Paid => '成立',
                self::Void => '失効',
            };
        }

        return match ($this) {
            self::Draft => '下書き',
            self::Sent => '送付済み',
            self::Paid => '入金済み',
            self::Void => '取消',
        };
    }

    /**
     * 画面上のステータスバッジに適用するTailwindクラス。
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-600',
            self::Sent => 'bg-blue-100 text-blue-700',
            self::Paid => 'bg-emerald-100 text-emerald-700',
            self::Void => 'bg-red-100 text-red-600',
        };
    }
}
