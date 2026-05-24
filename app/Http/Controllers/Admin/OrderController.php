<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignDeliveryRequest;
use App\Http\Requests\Admin\CancelOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::query()
            ->with(['user', 'address'])
            ->status($request->query('status'))
            ->dateRange($request->query('from'), $request->query('to'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => [
                'status' => $request->query('status'),
                'from' => $request->query('from'),
                'to' => $request->query('to'),
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load([
            'user',
            'address',
            'orderItems.product',
            'coupon',
            'statusHistories.changedBy',
            'deliveryUser',
            'latestPaymentTransaction',
        ]);

        return view('admin.orders.show', [
            'order' => $order,
            'deliveryStaff' => User::role('delivery')->orderBy('name')->get(),
        ]);
    }

    public function confirm(Order $order): RedirectResponse
    {
        $this->authorize('confirm', $order);

        try {
            $this->orderService->confirm($order, auth()->user());
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('order.invalid_transition', $e->getMessage());
        }

        return back()->with('order.confirmed', true);
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        $this->authorize('cancel', $order);

        try {
            $this->orderService->cancel($order, auth()->user(), $request->validated('reason'));
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('order.invalid_transition', $e->getMessage());
        }

        return back()->with('order.cancelled', true);
    }

    public function assignDelivery(AssignDeliveryRequest $request, Order $order): RedirectResponse
    {
        $this->authorize('assignDelivery', $order);

        $deliveryStaff = User::findOrFail($request->validated('delivery_user_id'));

        try {
            $this->orderService->assignDelivery($order, auth()->user(), $deliveryStaff);
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('order.invalid_transition', $e->getMessage());
        }

        return back()->with('order.delivery_assigned', true);
    }
}
