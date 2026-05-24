<?php

use App\Models\Order;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('order.{orderId}', function ($user, int $orderId) {
    $order = Order::find($orderId);

    if (! $order) {
        return false;
    }

    if ((int) $order->user_id === (int) $user->id) {
        return true;
    }

    return $user->hasAnyRole(['admin', 'kitchen', 'delivery']);
});

Broadcast::channel('kitchen', function ($user) {
    return $user->hasAnyRole(['kitchen', 'admin']);
});

Broadcast::channel('delivery.{userId}', function ($user, int $userId) {
    return (int) $user->id === $userId || $user->hasRole('admin');
});

Broadcast::channel('user.{userId}', function ($user, int $userId) {
    return (int) $user->id === $userId;
});
