<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCartItemRequest;
use App\Http\Requests\Customer\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cartService) {}

    public function index(): View
    {
        $user = auth()->user();
        $cartItems = $this->cartService->getItems($user);
        $subtotal = $this->cartService->getSubtotal($user);
        $deliveryFee = (float) config('ordering.delivery_fee');
        $total = $subtotal + $deliveryFee;

        return view('customer.cart.index', compact('cartItems', 'subtotal', 'deliveryFee', 'total'));
    }

    public function store(StoreCartItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $product = Product::findOrFail($validated['product_id']);

        if (auth()->check() && auth()->user()->hasRole('customer')) {
            $this->cartService->addItem(
                auth()->user(),
                $validated['product_id'],
                $validated['quantity']
            );
        } else {
            $this->cartService->addToSession(
                $validated['product_id'],
                $validated['quantity']
            );
        }

        return back()->with('cart.added', $product->name);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem): RedirectResponse
    {
        $this->authorize('update', $cartItem);

        $this->cartService->updateItem($cartItem, $request->validated('quantity'));

        return redirect()
            ->route('customer.cart.index')
            ->with('cart.updated', true);
    }

    public function destroy(CartItem $cartItem): RedirectResponse
    {
        $this->authorize('delete', $cartItem);

        $this->cartService->removeItem($cartItem);

        return redirect()
            ->route('customer.cart.index')
            ->with('cart.removed', true);
    }
}
