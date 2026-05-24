<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Order #:id', ['id' => $order->id]) }}
            </h2>
            <a href="{{ route('customer.orders.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">{{ __('View All Orders') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('order.placed'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ __('Your order has been placed successfully!') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex flex-wrap gap-4 items-center mb-6">
                        <x-order-status-badge :status="$order->status" class="text-sm px-3 py-1" id="order-status-badge" />
                        <span class="text-gray-500 text-sm">{{ __('Placed on :date', ['date' => $order->created_at->format('M j, Y g:i A')]) }}</span>
                    </div>

                    <div id="order-timeline">
                        <x-order-status-timeline :histories="$order->statusHistories" class="mb-6" />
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

                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="font-semibold text-lg mb-2">{{ __('Delivery Address') }}</h3>
                            <p class="font-medium">{{ $order->address->label }}</p>
                            <p class="text-gray-600">{{ $order->address->address }}</p>
                            <p class="text-gray-600">{{ $order->address->city }}</p>
                            <p class="text-gray-500 text-sm">{{ $order->address->phone }}</p>
                        </div>

                        <div>
                            <h3 class="font-semibold text-lg mb-2">{{ __('Payment & Notes') }}</h3>
                            <p class="text-gray-700">{{ __('Payment: :method', ['method' => ucfirst(str_replace('_', ' ', $order->payment_method))]) }}</p>
                            @if ($order->notes)
                                <p class="text-gray-600 mt-2">{{ $order->notes }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 border-t pt-4 max-w-sm ms-auto space-y-2">
                        <div class="flex justify-between">
                            <span>{{ __('Subtotal') }}</span>
                            <span>&pound;{{ number_format($order->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>{{ __('Delivery Fee') }}</span>
                            <span>&pound;{{ number_format($order->delivery_fee, 2) }}</span>
                        </div>
                        @if ($order->discount > 0)
                            <div class="flex justify-between text-green-700">
                                <span>{{ __('Discount') }}@if($order->coupon) ({{ $order->coupon->code }})@endif</span>
                                <span>-&pound;{{ number_format($order->discount, 2) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between font-semibold text-lg border-t pt-2">
                            <span>{{ __('Total') }}</span>
                            <span>&pound;{{ number_format($order->total, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            @if ($order->status->value === 'delivered')
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="font-semibold text-lg mb-4">{{ __('Leave a Review') }}</h3>

                        @if (session('review.submitted'))
                            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('review.submitted') }}</div>
                        @endif
                        @if (session('review.ineligible'))
                            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('review.ineligible') }}</div>
                        @endif

                        @foreach ($order->orderItems as $item)
                            <form action="{{ route('customer.reviews.store') }}" method="POST" class="mb-6 pb-6 border-b last:border-0 space-y-3">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                <p class="font-medium">{{ $item->product->name }}</p>
                                <x-star-rating :interactive="true" name="rating" />
                                <textarea name="comment" rows="3" class="w-full rounded-md border-gray-300 shadow-sm" placeholder="{{ __('Optional comment...') }}"></textarea>
                                <x-primary-button>{{ __('Submit Review') }}</x-primary-button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if (config('broadcasting.default') !== 'null' && ! in_array($order->status->value, ['delivered', 'cancelled'], true))
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    if (! window.Echo) return;

                    window.Echo.private('order.{{ $order->id }}')
                        .listen('.order.status.updated', (e) => {
                            window.location.reload();
                        });
                });
            </script>
        @endpush
    @endif
</x-app-layout>
