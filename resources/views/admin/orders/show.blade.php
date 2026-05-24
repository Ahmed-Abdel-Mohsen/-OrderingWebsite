<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Order #:id', ['id' => $order->id]) }}
            </h2>
            <a href="{{ route('admin.orders.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">{{ __('Back to Orders') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('order.confirmed'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ __('Order confirmed successfully.') }}</div>
            @endif
            @if (session('order.cancelled'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ __('Order cancelled successfully.') }}</div>
            @endif
            @if (session('order.delivery_assigned'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ __('Delivery staff assigned successfully.') }}</div>
            @endif
            @if (session('order.invalid_transition'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('order.invalid_transition') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex flex-wrap gap-4 items-center mb-6">
                        <x-order-status-badge :status="$order->status" class="text-sm px-3 py-1" />
                        <span class="text-gray-500 text-sm">{{ __('Placed on :date', ['date' => $order->created_at->format('M j, Y g:i A')]) }}</span>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h3 class="font-semibold text-lg mb-2">{{ __('Customer') }}</h3>
                            <p>{{ $order->user->name }}</p>
                            <p class="text-gray-600 text-sm">{{ $order->user->email }}</p>
                        </div>
                        <div>
                            <h3 class="font-semibold text-lg mb-2">{{ __('Delivery Address') }}</h3>
                            <p class="font-medium">{{ $order->address->label }}</p>
                            <p class="text-gray-600">{{ $order->address->address }}, {{ $order->address->city }}</p>
                            <p class="text-gray-500 text-sm">{{ $order->address->phone }}</p>
                        </div>
                    </div>

                    <h3 class="font-semibold text-lg mb-4">{{ __('Order Items') }}</h3>
                    <table class="min-w-full divide-y divide-gray-200 mb-6">
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Product') }}</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Qty') }}</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Unit Price') }}</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Line Total') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($order->orderItems as $item)
                                <tr>
                                    <td class="px-4 py-3">{{ $item->product->name }}</td>
                                    <td class="px-4 py-3">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3">&pound;{{ number_format($item->unit_price, 2) }}</td>
                                    <td class="px-4 py-3">&pound;{{ number_format($item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="max-w-sm ms-auto space-y-2 mb-6">
                        <div class="flex justify-between"><span>{{ __('Subtotal') }}</span><span>&pound;{{ number_format($order->subtotal, 2) }}</span></div>
                        <div class="flex justify-between"><span>{{ __('Delivery Fee') }}</span><span>&pound;{{ number_format($order->delivery_fee, 2) }}</span></div>
                        @if ($order->discount > 0)
                            <div class="flex justify-between text-green-700"><span>{{ __('Discount') }}</span><span>-&pound;{{ number_format($order->discount, 2) }}</span></div>
                        @endif
                        <div class="flex justify-between font-semibold text-lg border-t pt-2"><span>{{ __('Total') }}</span><span>&pound;{{ number_format($order->total, 2) }}</span></div>
                    </div>

                    <p class="text-gray-700 mb-2">{{ __('Payment: :method', ['method' => ucfirst(str_replace('_', ' ', $order->payment_method))]) }}</p>
                    @if ($order->payment_method === 'stripe')
                        <p class="text-gray-700 mb-2">{{ __('Payment Status: :status', ['status' => ucfirst(str_replace('_', ' ', $order->payment_status->value))]) }}</p>
                        @if ($order->latestPaymentTransaction)
                            <p class="text-gray-600 text-sm mb-2">{{ __('Transaction Ref: :ref', ['ref' => $order->latestPaymentTransaction->provider_reference]) }}</p>
                        @endif
                    @endif
                    @if ($order->notes)
                        <p class="text-gray-600 mb-4"><strong>{{ __('Notes') }}:</strong> {{ $order->notes }}</p>
                    @endif

                    @if ($order->deliveryUser)
                        <p class="text-gray-700 mb-4">{{ __('Assigned to') }}: {{ $order->deliveryUser->name }}</p>
                    @endif

                    <x-order-status-timeline :histories="$order->statusHistories" class="mb-6" />

                    <div class="border-t pt-6 space-y-4">
                        @can('confirm', $order)
                            <form method="POST" action="{{ route('admin.orders.confirm', $order) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700">
                                    {{ __('Confirm Order') }}
                                </button>
                            </form>
                        @endcan

                        @can('cancel', $order)
                            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="space-y-2">
                                @csrf
                                <label for="reason" class="block text-sm font-medium text-gray-700">{{ __('Cancellation Reason') }}</label>
                                <textarea name="reason" id="reason" rows="3" required minlength="3" maxlength="500" class="w-full rounded-md border-gray-300 shadow-sm">{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p class="text-red-600 text-sm">{{ $message }}</p>
                                @enderror
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md text-sm hover:bg-red-700">
                                    {{ __('Cancel Order') }}
                                </button>
                            </form>
                        @endcan

                        @can('assignDelivery', $order)
                            <form method="POST" action="{{ route('admin.orders.assignDelivery', $order) }}" class="flex flex-wrap gap-4 items-end">
                                @csrf
                                <div>
                                    <label for="delivery_user_id" class="block text-sm font-medium text-gray-700">{{ __('Assign Delivery Staff') }}</label>
                                    <select name="delivery_user_id" id="delivery_user_id" required class="mt-1 rounded-md border-gray-300 shadow-sm">
                                        <option value="">{{ __('Select staff') }}</option>
                                        @foreach ($deliveryStaff as $staff)
                                            <option value="{{ $staff->id }}" @selected($order->delivery_user_id === $staff->id)>{{ $staff->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('delivery_user_id')
                                        <p class="text-red-600 text-sm">{{ $message }}</p>
                                    @enderror
                                </div>
                                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm hover:bg-indigo-700">
                                    {{ __('Assign') }}
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
