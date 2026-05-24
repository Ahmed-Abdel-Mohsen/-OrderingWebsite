<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class CartResource extends JsonResource
{
    /**
     * @param  array{items: Collection, subtotal: float, delivery_fee: float, total: float}  $resource
     */
    public function __construct($resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'items' => $this->resource['items']->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product->name,
                'quantity' => $item->quantity,
                'unit_price' => number_format((float) $item->unit_price, 2, '.', ''),
                'line_total' => number_format((float) $item->line_total, 2, '.', ''),
            ])->values()->all(),
            'subtotal' => number_format($this->resource['subtotal'], 2, '.', ''),
            'delivery_fee' => number_format($this->resource['delivery_fee'], 2, '.', ''),
            'total' => number_format($this->resource['total'], 2, '.', ''),
        ];
    }
}
