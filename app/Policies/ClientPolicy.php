<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

/**
 * クライアント（取引先）に対する認可ルール。
 *
 * 一覧取得・作成は誰でも可能（一覧はコントローラー側で
 * 自分の分だけに絞り込む）。個別レコードの閲覧・更新・削除は
 * 自分が登録したクライアントに限定する。
 */
class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * 自分が登録したクライアントのみ閲覧を許可する。
     */
    public function view(User $user, Client $client): bool
    {
        return $user->id === $client->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * 自分が登録したクライアントのみ更新を許可する。
     */
    public function update(User $user, Client $client): bool
    {
        return $user->id === $client->user_id;
    }

    /**
     * 自分が登録したクライアントのみ削除を許可する。
     */
    public function delete(User $user, Client $client): bool
    {
        return $user->id === $client->user_id;
    }
}
