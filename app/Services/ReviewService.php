<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createOrUpdate(User $user, array $data): Review
    {
        if (! $this->isEligible($user, (int) $data['product_id'])) {
            throw ValidationException::withMessages([
                'product_id' => __('You can only review products from delivered orders.'),
            ]);
        }

        $review = Review::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'product_id' => $data['product_id'],
            ],
            [
                'rating' => $data['rating'],
                'comment' => isset($data['comment']) ? trim($data['comment']) : null,
                'is_visible' => true,
            ]
        );

        $this->invalidateRatingCache((int) $data['product_id']);

        return $review;
    }

    public function hide(Review $review): void
    {
        $review->update(['is_visible' => false]);
        $this->invalidateRatingCache($review->product_id);
    }

    public function unhide(Review $review): void
    {
        $review->update(['is_visible' => true]);
        $this->invalidateRatingCache($review->product_id);
    }

    public function getAverageRating(int $productId): float
    {
        return Cache::remember("product.{$productId}.rating", 300, function () use ($productId) {
            return (float) Review::query()
                ->forProduct($productId)
                ->visible()
                ->avg('rating') ?? 0;
        });
    }

    public function invalidateRatingCache(int $productId): void
    {
        Cache::forget("product.{$productId}.rating");
    }

    public function isEligible(User $user, int $productId): bool
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('status', OrderStatus::Delivered)
            ->whereHas('orderItems', fn ($query) => $query->where('product_id', $productId))
            ->exists();
    }
}
