<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 見積書・請求書のJSONレスポンス整形。
 *
 * ステータス・種別は値だけでなく表示用ラベル（type_label等）や
 * バッジ色（status_color）も併せて返し、フロントエンド側での
 * 表示ロジックの重複を避けている。client/itemsはeager loadされて
 * いる場合のみ含まれる。
 */
class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->labelFor($this->type),
            'status_color' => $this->status->badgeColor(),
            'subject' => $this->subject,
            'issue_date' => $this->issue_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'tax_rate' => (float) $this->tax_rate,
            'subtotal' => $this->subtotal,
            'tax_amount' => $this->tax_amount,
            'total' => $this->total,
            'notes' => $this->notes,
            'client' => new ClientResource($this->whenLoaded('client')),
            'items' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
