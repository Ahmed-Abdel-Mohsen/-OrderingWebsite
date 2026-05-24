<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\User;
use App\Notifications\NewKitchenOrderNotification;
use App\Notifications\OrderConfirmedNotification;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderOutForDeliveryNotification;
use App\Services\AnalyticsService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderStatusNotifications implements ShouldQueue
{
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing('user');

        match ($event->to) {
            OrderStatus::Confirmed => $this->handleConfirmed($order),
            OrderStatus::OutForDelivery => $order->user->notify(new OrderOutForDeliveryNotification($order)),
            OrderStatus::Delivered => $this->handleDelivered($order),
            default => null,
        };
    }

    private function handleConfirmed(\App\Models\Order $order): void
    {
        $order->user->notify(new OrderConfirmedNotification($order));

        User::role('kitchen')->get()->each(
            fn (User $staff) => $staff->notify(new NewKitchenOrderNotification($order))
        );
    }

    private function handleDelivered(\App\Models\Order $order): void
    {
        $order->user->notify(new OrderDeliveredNotification($order));
        AnalyticsService::invalidateCache();
    }
}
