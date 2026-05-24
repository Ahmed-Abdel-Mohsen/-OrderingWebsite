<?php

namespace App\Listeners;

use App\Services\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Session;

class MergeGuestCart
{
    public function __construct(private CartService $cartService) {}

    public function handle(Login $event): void
    {
        $sessionCart = session('cart', []);

        if ($sessionCart === []) {
            return;
        }

        $this->cartService->mergeSessionCart($event->user, $sessionCart);
        Session::forget('cart');
    }
}
