<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Paid = 'paid';
    case Void = 'void';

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
