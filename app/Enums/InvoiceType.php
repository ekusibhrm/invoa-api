<?php

namespace App\Enums;

enum InvoiceType: string
{
    case Estimate = 'estimate';
    case Invoice = 'invoice';

    public function label(): string
    {
        return match ($this) {
            self::Estimate => '見積書',
            self::Invoice => '請求書',
        };
    }

    public function numberPrefix(): string
    {
        return match ($this) {
            self::Estimate => 'EST',
            self::Invoice => 'INV',
        };
    }
}
