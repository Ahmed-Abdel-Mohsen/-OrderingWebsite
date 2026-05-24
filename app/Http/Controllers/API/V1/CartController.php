<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCartItemRequest;
use App\Http\Requests\Customer\UpdateCartItemRequest;
use App\Http\Resources\V1\CartResource;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    public function __construct(private CartService $cartService) {}

    public function show(): JsonResponse
    {
        return $this->cartResponse();
    }

    public function store(StoreCartItemRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $this->cartService->addItem(
            $request->user(),
            $validated['product_id'],
            $validated['quantity'],
        );

        return $this->cartResponse(201);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem): JsonResponse
    {
        $this->authorize('update', $cartItem);

        $this->cartService->updateItem($cartItem, $request->validated('quantity'));

        return $this->cartResponse();
    }

    public function destroy(CartItem $cartItem): JsonResponse
    {
        $this->authorize('delete', $cartItem);

        $this->cartService->removeItem($cartItem);

        return $this->cartResponse();
    }

    private function cartResponse(int $status = 200): JsonResponse
    {
        $user = auth()->user();
        $subtotal = $this->cartService->getSubtotal($user);
        $deliveryFee = (float) config('ordering.delivery_fee');

        return (new CartResource([
            'items' => $this->cartService->getItems($user),
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
        ]))->response()->setStatusCode($status);
    }
}
