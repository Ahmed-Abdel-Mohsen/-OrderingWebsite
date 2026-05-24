<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;

class CartService
{
    public function getOrCreateCart(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    public function addItem(User $user, int $productId, int $qty): CartItem
    {
        $product = Product::available()->findOrFail($productId);
        $cart = $this->getOrCreateCart($user);

        $existing = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->update([
                'quantity' => $existing->quantity + $qty,
            ]);

            return $existing->fresh();
        }

        return CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $productId,
            'quantity' => $qty,
            'unit_price' => $product->price,
        ]);
    }

    public function updateItem(CartItem $item, int $qty): void
    {
        $item->update(['quantity' => $qty]);
    }

    public function removeItem(CartItem $item): void
    {
        $item->delete();
    }

    /**
     * @return Collection<int, CartItem>
     */
    public function getItems(User $user): Collection
    {
        $cart = $this->getOrCreateCart($user);

        return CartItem::query()
            ->where('cart_id', $cart->id)
            ->with('product')
            ->get();
    }

    public function getSubtotal(User $user): float
    {
        return (float) $this->getItems($user)->sum(
            fn (CartItem $item) => $item->quantity * $item->unit_price
        );
    }

    public function clearCart(User $user): void
    {
        $cart = Cart::query()->where('user_id', $user->id)->first();

        if ($cart) {
            $cart->cartItems()->delete();
        }
    }

    public function mergeSessionCart(User $user, array $sessionCart): void
    {
        if ($sessionCart === []) {
            return;
        }

        $cart = $this->getOrCreateCart($user);
        $existingProductIds = CartItem::query()
            ->where('cart_id', $cart->id)
            ->pluck('product_id')
            ->all();

        foreach ($sessionCart as $item) {
            $productId = (int) ($item['product_id'] ?? 0);

            if ($productId === 0 || in_array($productId, $existingProductIds, true)) {
                continue;
            }

            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $productId,
                'quantity' => (int) $item['quantity'],
                'unit_price' => (float) $item['unit_price'],
            ]);
        }
    }

    public function addToSession(int $productId, int $qty): void
    {
        $product = Product::available()->findOrFail($productId);
        $cart = session('cart', []);

        if (isset($cart[$productId])) {
            $cart[$productId]['quantity'] += $qty;
        } else {
            $cart[$productId] = [
                'product_id' => $productId,
                'quantity' => $qty,
                'unit_price' => (float) $product->price,
            ];
        }

        session(['cart' => $cart]);
    }

    public function getSessionItemCount(): int
    {
        return count(session('cart', []));
    }
}
