<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdated;
use App\Events\OrderStatusChanged;

class BroadcastOrderStatusUpdate
{
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['statusHistories']);
        $latest = $order->statusHistories->last();

        broadcast(new OrderStatusUpdated(
            order: $order,
            status: $event->to,
            timelineEntry: [
                'from_status' => $latest?->from_status,
                'to_status' => $latest?->to_status ?? $event->to->value,
                'changed_at' => ($latest?->created_at ?? now())->toIso8601String(),
            ],
        ));
    }
}
