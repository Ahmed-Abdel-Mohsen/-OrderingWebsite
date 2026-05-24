<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'customer@demo.com')->first();

        if (! $customer) {
            return;
        }

        $deliveredOrder = Order::query()
            ->where('user_id', $customer->id)
            ->where('status', OrderStatus::Delivered)
            ->with('orderItems.product')
            ->first();

        if (! $deliveredOrder) {
            return;
        }

        $items = $deliveredOrder->orderItems->take(5);
        $comments = [
            'Great taste, would order again.',
            'Very fresh and well prepared.',
            'Good portion size for the price.',
            'A bit salty but overall enjoyable.',
            'Perfect for a quick lunch.',
        ];

        foreach ($items as $index => $item) {
            Review::query()->updateOrCreate(
                [
                    'user_id' => $customer->id,
                    'product_id' => $item->product_id,
                ],
                [
                    'rating' => 4 + ($index % 2),
                    'comment' => $comments[$index % count($comments)],
                    'is_visible' => $index !== 4,
                ]
            );
        }

        $extraProduct = Product::query()->where('is_available', true)->skip(1)->first();

        if ($extraProduct) {
            Review::query()->updateOrCreate(
                [
                    'user_id' => $customer->id,
                    'product_id' => $extraProduct->id,
                ],
                [
                    'rating' => 5,
                    'comment' => 'Hidden review for moderation demo.',
                    'is_visible' => false,
                ]
            );
        }
    }
}
