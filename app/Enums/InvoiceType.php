<?php

namespace App\Enums;

/**
 * 書類の種別（見積書 or 請求書）。
 *
 * 同じInvoiceモデルで見積書・請求書の両方を表現し、
 * この値によって表示ラベルや採番プレフィックスを出し分ける。
 */
enum InvoiceType: string
{
    case Estimate = 'estimate';
    case Invoice = 'invoice';

    /**
     * 画面・PDFに表示する日本語ラベル。
     */
    public function label(): string
    {
        return match ($this) {
            self::Estimate => '見積書',
            self::Invoice => '請求書',
        };
    }

    /**
     * 書類番号（例: EST-2026-0001）の先頭に付与するプレフィックス。
     */
    public function numberPrefix(): string
    {
        return match ($this) {
            self::Estimate => 'EST',
            self::Invoice => 'INV',
        };
    }
}
