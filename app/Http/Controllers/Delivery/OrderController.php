<?php

namespace App\Http\Controllers\Delivery;

use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
    ) {}

    public function history(): View
    {
        $orders = Order::deliveredBy(auth()->id())
            ->with(['address', 'user'])
            ->paginate(15);

        return view('delivery.history', compact('orders'));
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['address', 'user', 'orderItems.product']);

        return view('delivery.orders.show', compact('order'));
    }

    public function markOutForDelivery(Order $order): RedirectResponse
    {
        $this->authorize('advanceStatus', $order);

        try {
            $this->orderService->markOutForDelivery($order, auth()->user());
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('order.invalid_transition', $e->getMessage());
        }

        return redirect()->route('delivery.dashboard')->with('order.status_updated', true);
    }

    public function markDelivered(Order $order): RedirectResponse
    {
        $this->authorize('advanceStatus', $order);

        try {
            $this->orderService->markDelivered($order, auth()->user());
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('order.invalid_transition', $e->getMessage());
        }

        return redirect()->route('delivery.dashboard')->with('order.status_updated', true);
    }
}
