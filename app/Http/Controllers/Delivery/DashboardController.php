<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $orders = Order::deliveryActive(auth()->id())
            ->with(['address', 'user', 'orderItems.product'])
            ->get();

        return view('delivery.dashboard', compact('orders'));
    }
}
