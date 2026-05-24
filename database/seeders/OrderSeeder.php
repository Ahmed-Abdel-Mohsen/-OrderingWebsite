<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'customer@demo.com')->first();
        $admin = User::where('email', 'admin@demo.com')->first();
        $kitchen = User::where('email', 'kitchen@demo.com')->first();
        $delivery = User::where('email', 'delivery@demo.com')->first();
        $address = Address::where('user_id', $customer?->id)->first();
        $product = Product::query()->where('is_available', true)->first();

        if (! $customer || ! $admin || ! $kitchen || ! $delivery || ! $address || ! $product) {
            return;
        }

        $statusPaths = [
            OrderStatus::Pending->value => [
                ['from' => null, 'to' => OrderStatus::Pending->value, 'by' => $customer->id],
            ],
            OrderStatus::Confirmed->value => [
                ['from' => null, 'to' => OrderStatus::Pending->value, 'by' => $customer->id],
                ['from' => OrderStatus::Pending->value, 'to' => OrderStatus::Confirmed->value, 'by' => $admin->id],
            ],
            OrderStatus::Preparing->value => [
                ['from' => null, 'to' => OrderStatus::Pending->value, 'by' => $customer->id],
                ['from' => OrderStatus::Pending->value, 'to' => OrderStatus::Confirmed->value, 'by' => $admin->id],
                ['from' => OrderStatus::Confirmed->value, 'to' => OrderStatus::Preparing->value, 'by' => $kitchen->id],
            ],
            OrderStatus::ReadyForDelivery->value => [
                ['from' => null, 'to' => OrderStatus::Pending->value, 'by' => $customer->id],
                ['from' => OrderStatus::Pending->value, 'to' => OrderStatus::Confirmed->value, 'by' => $admin->id],
                ['from' => OrderStatus::Confirmed->value, 'to' => OrderStatus::Preparing->value, 'by' => $kitchen->id],
                ['from' => OrderStatus::Preparing->value, 'to' => OrderStatus::ReadyForDelivery->value, 'by' => $kitchen->id],
            ],
            OrderStatus::OutForDelivery->value => [
                ['from' => null, 'to' => OrderStatus::Pending->value, 'by' => $customer->id],
                ['from' => OrderStatus::Pending->value, 'to' => OrderStatus::Confirmed->value, 'by' => $admin->id],
                ['from' => OrderStatus::Confirmed->value, 'to' => OrderStatus::Preparing->value, 'by' => $kitchen->id],
                ['from' => OrderStatus::Preparing->value, 'to' => OrderStatus::ReadyForDelivery->value, 'by' => $kitchen->id],
                ['from' => OrderStatus::ReadyForDelivery->value, 'to' => OrderStatus::OutForDelivery->value, 'by' => $delivery->id],
            ],
            OrderStatus::Delivered->value => [
                ['from' => null, 'to' => OrderStatus::Pending->value, 'by' => $customer->id],
                ['from' => OrderStatus::Pending->value, 'to' => OrderStatus::Confirmed->value, 'by' => $admin->id],
                ['from' => OrderStatus::Confirmed->value, 'to' => OrderStatus::Preparing->value, 'by' => $kitchen->id],
                ['from' => OrderStatus::Preparing->value, 'to' => OrderStatus::ReadyForDelivery->value, 'by' => $kitchen->id],
                ['from' => OrderStatus::ReadyForDelivery->value, 'to' => OrderStatus::OutForDelivery->value, 'by' => $delivery->id],
                ['from' => OrderStatus::OutForDelivery->value, 'to' => OrderStatus::Delivered->value, 'by' => $delivery->id],
            ],
            OrderStatus::Cancelled->value => [
                ['from' => null, 'to' => OrderStatus::Pending->value, 'by' => $customer->id],
                ['from' => OrderStatus::Pending->value, 'to' => OrderStatus::Confirmed->value, 'by' => $admin->id],
                ['from' => OrderStatus::Confirmed->value, 'to' => OrderStatus::Cancelled->value, 'by' => $admin->id, 'note' => 'Customer called to cancel'],
            ],
        ];

        $deliveryStatuses = [
            OrderStatus::ReadyForDelivery->value,
            OrderStatus::OutForDelivery->value,
            OrderStatus::Delivered->value,
        ];

        foreach ($statusPaths as $status => $historyPath) {
            $subtotal = (float) $product->price * 2;
            $deliveryFee = (float) config('ordering.delivery_fee', 5.00);
            $total = $subtotal + $deliveryFee;

            $order = Order::create([
                'user_id' => $customer->id,
                'address_id' => $address->id,
                'delivery_user_id' => in_array($status, $deliveryStatuses, true) ? $delivery->id : null,
                'status' => $status,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'discount' => 0,
                'total' => $total,
                'payment_method' => 'cash_on_delivery',
                'payment_status' => PaymentStatus::NotRequired,
                'notes' => 'Demo order — status: '.$status,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => 2,
                'unit_price' => $product->price,
            ]);

            foreach ($historyPath as $index => $entry) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => $entry['from'],
                    'to_status' => $entry['to'],
                    'changed_by' => $entry['by'],
                    'note' => $entry['note'] ?? null,
                    'created_at' => now()->subMinutes(count($historyPath) - $index),
                ]);
            }
        }

        $stripeOrder = Order::create([
            'user_id' => $customer->id,
            'address_id' => $address->id,
            'status' => OrderStatus::Pending,
            'subtotal' => (float) $product->price,
            'delivery_fee' => (float) config('ordering.delivery_fee', 5.00),
            'discount' => 0,
            'total' => (float) $product->price + (float) config('ordering.delivery_fee', 5.00),
            'payment_method' => 'stripe',
            'payment_status' => PaymentStatus::Paid,
            'notes' => 'Demo Stripe-paid order',
        ]);

        OrderItem::create([
            'order_id' => $stripeOrder->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $product->price,
        ]);

        OrderStatusHistory::create([
            'order_id' => $stripeOrder->id,
            'from_status' => null,
            'to_status' => OrderStatus::Pending->value,
            'changed_by' => $customer->id,
        ]);

        PaymentTransaction::create([
            'order_id' => $stripeOrder->id,
            'provider' => 'stripe',
            'provider_reference' => 'cs_test_demo_'.uniqid(),
            'amount' => $stripeOrder->total,
            'currency' => config('payments.currency', 'usd'),
            'status' => 'succeeded',
            'completed_at' => now(),
        ]);
    }
}
