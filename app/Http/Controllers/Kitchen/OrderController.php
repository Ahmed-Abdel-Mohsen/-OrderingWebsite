<?php

namespace App\Http\Controllers\Kitchen;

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

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['user', 'orderItems.product']);

        return view('kitchen.orders.show', compact('order'));
    }

    public function markPreparing(Order $order): RedirectResponse
    {
        $this->authorize('advanceStatus', $order);

        try {
            $this->orderService->markPreparing($order, auth()->user());
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('order.invalid_transition', $e->getMessage());
        }

        return redirect()->route('kitchen.dashboard')->with('order.status_updated', true);
    }

    public function markReady(Order $order): RedirectResponse
    {
        $this->authorize('advanceStatus', $order);

        try {
            $this->orderService->markReadyForDelivery($order, auth()->user());
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('order.invalid_transition', $e->getMessage());
        }

        return redirect()->route('kitchen.dashboard')->with('order.status_updated', true);
    }
}
