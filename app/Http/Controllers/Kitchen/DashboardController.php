<?php

namespace App\Http\Controllers\Kitchen;

use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $orders = Order::kitchenQueue()
            ->with(['user', 'orderItems.product'])
            ->get();

        return view('kitchen.dashboard', compact('orders'));
    }
}
