<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\KitchenQueueUpdated;
use App\Events\OrderStatusChanged;

class BroadcastKitchenQueueUpdate
{
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing('user');

        $action = match ($event->to) {
            OrderStatus::Confirmed => 'added',
            OrderStatus::ReadyForDelivery, OrderStatus::Cancelled, OrderStatus::Delivered => 'removed',
            default => 'updated',
        };

        if (! in_array($event->to, [
            OrderStatus::Confirmed,
            OrderStatus::Preparing,
            OrderStatus::ReadyForDelivery,
            OrderStatus::Cancelled,
        ], true) && $event->from !== OrderStatus::Confirmed && $event->from !== OrderStatus::Preparing) {
            return;
        }

        broadcast(new KitchenQueueUpdated(
            action: $action,
            orderSummary: $this->summarize($order),
        ));
    }

    /**
     * @return array{id: int, status: string, customer_name: string, total: string, created_at: string}
     */
    private function summarize(\App\Models\Order $order): array
    {
        return [
            'id' => $order->id,
            'status' => $order->status->value,
            'customer_name' => $order->user->name,
            'total' => number_format((float) $order->total, 2, '.', ''),
            'created_at' => $order->created_at?->toIso8601String() ?? now()->toIso8601String(),
        ];
    }
}
