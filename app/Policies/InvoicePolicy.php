<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/**
 * 見積書・請求書に対する認可ルール。
 *
 * 他ユーザーが発行した見積書・請求書の閲覧・更新・削除・PDF出力を
 * 防ぐため、すべて発行者本人（user_id）と一致するかで判定する。
 */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * 自分が発行した見積書・請求書のみ閲覧を許可する。
     * PDFダウンロードもこのルールで認可される。
     */
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->id === $invoice->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * 自分が発行した見積書・請求書のみ更新を許可する。
     */
    public function update(User $user, Invoice $invoice): bool
    {
        return $user->id === $invoice->user_id;
    }

    /**
     * 自分が発行した見積書・請求書のみ削除を許可する。
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->id === $invoice->user_id;
    }
}
