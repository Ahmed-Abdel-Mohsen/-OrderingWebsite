<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Order #:id', ['id' => $order->id]) }}
            </h2>
            <a href="{{ route('delivery.dashboard') }}" class="text-sm text-indigo-600 hover:text-indigo-900">{{ __('Back to Panel') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-4"><x-order-status-badge :status="$order->status" class="text-sm px-3 py-1" /></div>

                    <h3 class="font-semibold text-lg mb-2">{{ __('Delivery Address') }}</h3>
                    <p class="font-medium">{{ $order->address->label }}</p>
                    <p class="text-gray-600">{{ $order->address->address }}, {{ $order->address->city }}</p>
                    <p class="text-gray-500 mb-6">{{ $order->address->phone }}</p>

                    <h3 class="font-semibold text-lg mb-2">{{ __('Order Summary') }}</h3>
                    <ul class="list-disc list-inside mb-6 space-y-1">
                        @foreach ($order->orderItems as $item)
                            <li>{{ $item->quantity }}× {{ $item->product->name }}</li>
                        @endforeach
                    </ul>

                    <p class="text-gray-700 mb-6">
                        {{ __('Payment: :method', ['method' => ucfirst(str_replace('_', ' ', $order->payment_method))]) }}
                        — &pound;{{ number_format($order->total, 2) }}
                    </p>

                    <div class="flex flex-wrap gap-2">
                        @if ($order->status === \App\Enums\OrderStatus::ReadyForDelivery)
                            <form method="POST" action="{{ route('delivery.orders.outForDelivery', $order) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm hover:bg-indigo-700">
                                    {{ __('Out for Delivery') }}
                                </button>
                            </form>
                        @endif

                        @if ($order->status === \App\Enums\OrderStatus::OutForDelivery)
                            <form method="POST" action="{{ route('delivery.orders.delivered', $order) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md text-sm hover:bg-green-700">
                                    {{ __('Mark Delivered') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
