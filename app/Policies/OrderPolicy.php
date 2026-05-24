<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('customer') && $user->id === $order->user_id) {
            return true;
        }

        if ($user->hasRole('kitchen') && in_array($order->status, [
            OrderStatus::Confirmed,
            OrderStatus::Preparing,
        ], true)) {
            return true;
        }

        if ($user->hasRole('delivery') && $order->delivery_user_id === $user->id) {
            return true;
        }

        return false;
    }

    public function confirm(User $user, Order $order): bool
    {
        return $user->hasRole('admin') && $order->status === OrderStatus::Pending;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->hasRole('admin') && $order->isCancellable();
    }

    public function assignDelivery(User $user, Order $order): bool
    {
        return $user->hasRole('admin') && $order->status === OrderStatus::ReadyForDelivery;
    }

    public function advanceStatus(User $user, Order $order): bool
    {
        if ($user->hasRole('kitchen')) {
            return in_array($order->status, [
                OrderStatus::Confirmed,
                OrderStatus::Preparing,
            ], true);
        }

        if ($user->hasRole('delivery') && $order->delivery_user_id === $user->id) {
            return in_array($order->status, [
                OrderStatus::ReadyForDelivery,
                OrderStatus::OutForDelivery,
            ], true);
        }

        return false;
    }
}
