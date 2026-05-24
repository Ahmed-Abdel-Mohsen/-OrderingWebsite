<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Kitchen Queue') }}
        </h2>
    </x-slot>

    <div class="py-12" id="kitchen-queue">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('order.status_updated'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ __('Order status updated.') }}
                </div>
            @endif
            @if (session('order.invalid_transition'))
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    {{ session('order.invalid_transition') }}
                </div>
            @endif

            @if ($orders->isEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 text-center">
                        {{ __('No orders in the kitchen queue.') }}
                    </div>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($orders as $order)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 class="font-semibold text-lg">{{ __('Order #:id', ['id' => $order->id]) }}</h3>
                                        <p class="text-sm text-gray-600">{{ $order->user->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $order->created_at->format('M j, Y g:i A') }}</p>
                                    </div>
                                    <x-order-status-badge :status="$order->status" />
                                </div>

                                <p class="text-sm text-gray-600 mb-4">
                                    {{ trans_choice(':count item|:count items', $order->orderItems->sum('quantity'), ['count' => $order->orderItems->sum('quantity')]) }}
                                </p>

                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('kitchen.orders.show', $order) }}" class="text-sm text-indigo-600 hover:text-indigo-900">{{ __('View Details') }}</a>

                                    @if ($order->status === \App\Enums\OrderStatus::Confirmed)
                                        <form method="POST" action="{{ route('kitchen.orders.preparing', $order) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 bg-orange-600 text-white rounded text-sm hover:bg-orange-700">
                                                {{ __('Start Preparing') }}
                                            </button>
                                        </form>
                                    @endif

                                    @if ($order->status === \App\Enums\OrderStatus::Preparing)
                                        <form method="POST" action="{{ route('kitchen.orders.ready', $order) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 bg-purple-600 text-white rounded text-sm hover:bg-purple-700">
                                                {{ __('Mark Ready for Delivery') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if (config('broadcasting.default') !== 'null')
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    if (! window.Echo) return;

                    window.Echo.private('kitchen')
                        .listen('.kitchen.queue.updated', () => window.location.reload());
                });
            </script>
        @endpush
    @endif
</x-app-layout>
