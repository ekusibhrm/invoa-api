<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Policies\ClientPolicy;
use Illuminate\Http\Request;

/**
 * クライアント（取引先）のCRUDを扱うコントローラー。
 *
 * 一覧・詳細はログイン中ユーザーが登録したクライアントのみを対象とし、
 * 他ユーザーのデータへのアクセスは{@see ClientPolicy}で拒否される。
 */
class ClientController extends Controller
{
    /**
     * ログイン中ユーザーのクライアント一覧を取得する。
     * クエリパラメータ `q` で名前の部分一致検索ができる。
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Client::class);

        $clients = $request->user()
            ->clients()
            ->withCount('invoices')
            ->when($request->string('q')->isNotEmpty(), fn ($query) => $query->where('name', 'like', '%'.$request->string('q').'%'))
            ->orderBy('name')
            ->get();

        return ClientResource::collection($clients);
    }

    /**
     * ログイン中ユーザー配下のクライアントとして新規作成する。
     */
    public function store(StoreClientRequest $request)
    {
        $this->authorize('create', Client::class);

        $client = $request->user()->clients()->create($request->validated());

        return new ClientResource($client);
    }

    public function show(Client $client)
    {
        $this->authorize('view', $client);

        $client->loadCount('invoices');

        return new ClientResource($client);
    }

    public function update(UpdateClientRequest $request, Client $client)
    {
        $this->authorize('update', $client);

        $client->update($request->validated());

        return new ClientResource($client);
    }

    public function destroy(Client $client)
    {
        $this->authorize('delete', $client);

        $client->delete();

        return response()->noContent();
    }
}
