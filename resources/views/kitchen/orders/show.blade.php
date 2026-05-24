<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Order #:id', ['id' => $order->id]) }}
            </h2>
            <a href="{{ route('kitchen.dashboard') }}" class="text-sm text-indigo-600 hover:text-indigo-900">{{ __('Back to Queue') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-4"><x-order-status-badge :status="$order->status" class="text-sm px-3 py-1" /></div>

                    <h3 class="font-semibold text-lg mb-4">{{ __('Items to Prepare') }}</h3>
                    <ul class="list-disc list-inside mb-6 space-y-1">
                        @foreach ($order->orderItems as $item)
                            <li>{{ $item->quantity }}× {{ $item->product->name }}</li>
                        @endforeach
                    </ul>

                    @if ($order->notes)
                        <div class="mb-6 p-4 bg-yellow-50 rounded">
                            <h4 class="font-semibold text-sm mb-1">{{ __('Customer Notes') }}</h4>
                            <p class="text-gray-700">{{ $order->notes }}</p>
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-2">
                        @if ($order->status === \App\Enums\OrderStatus::Confirmed)
                            <form method="POST" action="{{ route('kitchen.orders.preparing', $order) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-md text-sm hover:bg-orange-700">
                                    {{ __('Start Preparing') }}
                                </button>
                            </form>
                        @endif

                        @if ($order->status === \App\Enums\OrderStatus::Preparing)
                            <form method="POST" action="{{ route('kitchen.orders.ready', $order) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-purple-600 text-white rounded-md text-sm hover:bg-purple-700">
                                    {{ __('Mark Ready for Delivery') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
