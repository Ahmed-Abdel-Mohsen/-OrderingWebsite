<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\DeliveryQueueUpdated;
use App\Events\OrderAssigned;
use App\Events\OrderStatusChanged;

class BroadcastDeliveryQueueUpdate
{
    public function handle(OrderAssigned|OrderStatusChanged $event): void
    {
        if ($event instanceof OrderAssigned) {
            $order = $event->order->loadMissing('user');

            broadcast(new DeliveryQueueUpdated(
                deliveryUserId: $event->deliveryStaff->id,
                action: 'added',
                orderSummary: $this->summarize($order),
            ));

            return;
        }

        $order = $event->order->loadMissing('user');

        if (! $order->delivery_user_id) {
            return;
        }

        if (! in_array($event->to, [
            OrderStatus::OutForDelivery,
            OrderStatus::Delivered,
            OrderStatus::Cancelled,
            OrderStatus::ReadyForDelivery,
        ], true)) {
            return;
        }

        $action = match ($event->to) {
            OrderStatus::Delivered, OrderStatus::Cancelled => 'removed',
            default => 'updated',
        };

        broadcast(new DeliveryQueueUpdated(
            deliveryUserId: $order->delivery_user_id,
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
