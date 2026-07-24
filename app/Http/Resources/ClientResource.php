<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * クライアント（取引先）のJSONレスポンス整形。
 *
 * invoices_countは`withCount('invoices')`済みのときだけ含まれる。
 */
class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'contact_name' => $this->contact_name,
            'postal_code' => $this->postal_code,
            'address' => $this->address,
            'email' => $this->email,
            'phone' => $this->phone,
            'notes' => $this->notes,
            'invoices_count' => $this->whenCounted('invoices'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
