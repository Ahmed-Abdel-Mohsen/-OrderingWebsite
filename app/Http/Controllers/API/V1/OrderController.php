<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $orders = $request->user()
            ->orders()
            ->with('address')
            ->status($request->query('status'))
            ->latest()
            ->paginate($perPage);

        return OrderResource::collection($orders)->response();
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $order->load(['address', 'orderItems.product', 'statusHistories.changedBy']);

        return (new OrderResource($order))->response();
    }
}
