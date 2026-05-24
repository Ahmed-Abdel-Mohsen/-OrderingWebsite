<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderAssigned;
use App\Events\OrderStatusChanged;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * @var array<string, array<string, list<string>>>
     */
    private array $allowedTransitions = [
        'pending' => [
            'confirmed' => ['admin'],
            'cancelled' => ['admin'],
        ],
        'confirmed' => [
            'preparing' => ['kitchen'],
            'cancelled' => ['admin'],
        ],
        'preparing' => [
            'ready_for_delivery' => ['kitchen'],
            'cancelled' => ['admin'],
        ],
        'ready_for_delivery' => [
            'out_for_delivery' => ['delivery'],
            'cancelled' => ['admin'],
        ],
        'out_for_delivery' => [
            'delivered' => ['delivery'],
        ],
    ];

    public function __construct(
        private CartService $cartService,
        private CheckoutService $checkoutService,
    ) {}

    public function createFromCart(
        User $user,
        int $addressId,
        ?Coupon $coupon,
        string $paymentMethod,
        ?string $notes
    ): Order {
        return DB::transaction(function () use ($user, $addressId, $coupon, $paymentMethod, $notes) {
            $this->checkoutService->validateCart($user);
            $summary = $this->checkoutService->buildSummary($user, $coupon);
            $cartItems = $this->cartService->getItems($user);

            $paymentStatus = $paymentMethod === 'stripe'
                ? PaymentStatus::Pending
                : PaymentStatus::NotRequired;

            $order = Order::create([
                'user_id' => $user->id,
                'address_id' => $addressId,
                'coupon_id' => $coupon?->id,
                'status' => OrderStatus::Pending,
                'subtotal' => $summary['subtotal'],
                'delivery_fee' => $summary['deliveryFee'],
                'discount' => $summary['discount'],
                'total' => $summary['total'],
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'notes' => $notes,
            ]);

            foreach ($cartItems as $cartItem) {
                $order->orderItems()->create([
                    'product_id' => $cartItem->product_id,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $cartItem->unit_price,
                ]);
            }

            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => OrderStatus::Pending->value,
                'changed_by' => $user->id,
            ]);

            if ($coupon) {
                DB::table('coupons')
                    ->where('id', $coupon->id)
                    ->increment('times_used');
            }

            $this->cartService->clearCart($user);

            return $order->load(['address', 'orderItems.product', 'coupon']);
        });
    }

    public function transitionTo(
        Order $order,
        OrderStatus $to,
        User $actor,
        ?string $note = null
    ): Order {
        $result = DB::transaction(function () use ($order, $to, $actor, $note) {
            $order->refresh();
            $from = $order->status;

            if (in_array($from, [OrderStatus::Delivered, OrderStatus::Cancelled], true)) {
                throw new InvalidOrderTransitionException($order, $to->value, 'order is in a terminal state');
            }

            $allowedRoles = $this->allowedTransitions[$from->value][$to->value] ?? null;

            if ($allowedRoles === null) {
                throw new InvalidOrderTransitionException($order, $to->value, 'transition is not allowed');
            }

            if (! $this->actorHasAllowedRole($actor, $allowedRoles)) {
                throw new InvalidOrderTransitionException($order, $to->value, 'unauthorised role for this transition');
            }

            if ($to === OrderStatus::Cancelled && ($note === null || strlen(trim($note)) < 3)) {
                throw new InvalidOrderTransitionException($order, $to->value, 'cancellation reason is required');
            }

            if (in_array('delivery', $allowedRoles, true) && $order->delivery_user_id !== $actor->id) {
                throw new InvalidOrderTransitionException($order, $to->value, 'order is not assigned to you');
            }

            $order->update(['status' => $to]);

            $order->statusHistories()->create([
                'from_status' => $from->value,
                'to_status' => $to->value,
                'changed_by' => $actor->id,
                'note' => $note,
            ]);

            return [
                'order' => $order->fresh(['user', 'address', 'orderItems.product', 'coupon', 'statusHistories.changedBy', 'deliveryUser']),
                'from' => $from,
            ];
        });

        event(new OrderStatusChanged($result['order'], $result['from'], $to, $actor));

        return $result['order'];
    }

    public function confirm(Order $order, User $admin): Order
    {
        return $this->transitionTo($order, OrderStatus::Confirmed, $admin);
    }

    public function cancel(Order $order, User $admin, string $reason): Order
    {
        return $this->transitionTo($order, OrderStatus::Cancelled, $admin, $reason);
    }

    public function assignDelivery(Order $order, User $admin, User $deliveryStaff): Order
    {
        if (! $admin->hasRole('admin')) {
            throw new InvalidOrderTransitionException($order, $order->status->value, 'only admins can assign delivery staff');
        }

        if (! $deliveryStaff->hasRole('delivery')) {
            throw new InvalidOrderTransitionException($order, $order->status->value, 'selected user is not delivery staff');
        }

        if ($order->status !== OrderStatus::ReadyForDelivery) {
            throw new InvalidOrderTransitionException($order, $order->status->value, 'order must be ready for delivery');
        }

        $order->update(['delivery_user_id' => $deliveryStaff->id]);

        $order = $order->fresh(['user', 'address', 'orderItems.product', 'coupon', 'statusHistories.changedBy', 'deliveryUser']);

        event(new OrderAssigned($order, $deliveryStaff));

        return $order;
    }

    public function markPreparing(Order $order, User $kitchenStaff): Order
    {
        return $this->transitionTo($order, OrderStatus::Preparing, $kitchenStaff);
    }

    public function markReadyForDelivery(Order $order, User $kitchenStaff): Order
    {
        return $this->transitionTo($order, OrderStatus::ReadyForDelivery, $kitchenStaff);
    }

    public function markOutForDelivery(Order $order, User $deliveryStaff): Order
    {
        return $this->transitionTo($order, OrderStatus::OutForDelivery, $deliveryStaff);
    }

    public function markDelivered(Order $order, User $deliveryStaff): Order
    {
        return $this->transitionTo($order, OrderStatus::Delivered, $deliveryStaff);
    }

    /**
     * @param  list<string>  $allowedRoles
     */
    private function actorHasAllowedRole(User $actor, array $allowedRoles): bool
    {
        foreach ($allowedRoles as $role) {
            if ($actor->hasRole($role)) {
                return true;
            }
        }

        return false;
    }
}
