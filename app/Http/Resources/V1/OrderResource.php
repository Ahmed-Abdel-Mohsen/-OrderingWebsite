<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status->value,
            'subtotal' => number_format((float) $this->subtotal, 2, '.', ''),
            'delivery_fee' => number_format((float) $this->delivery_fee, 2, '.', ''),
            'discount' => number_format((float) $this->discount, 2, '.', ''),
            'total' => number_format((float) $this->total, 2, '.', ''),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => $this->whenLoaded('orderItems', fn () => $this->orderItems->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'quantity' => $item->quantity,
                'unit_price' => number_format((float) $item->unit_price, 2, '.', ''),
                'line_total' => number_format((float) $item->line_total, 2, '.', ''),
            ])->values()->all()),
            'address' => AddressResource::make($this->whenLoaded('address')),
            'timeline' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->map(fn ($entry) => [
                'from_status' => $entry->from_status,
                'to_status' => $entry->to_status,
                'note' => $entry->note,
                'changed_at' => $entry->created_at?->toIso8601String(),
                'changed_by' => $entry->relationLoaded('changedBy') && $entry->changedBy
                    ? $entry->changedBy->name
                    : null,
            ])->values()->all()),
        ];
    }
}
