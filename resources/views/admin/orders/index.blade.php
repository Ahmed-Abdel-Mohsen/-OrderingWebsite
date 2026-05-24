<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Orders') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">{{ __('Status') }}</label>
                            <select name="status" id="status" class="mt-1 rounded-md border-gray-300 shadow-sm">
                                <option value="">{{ __('All statuses') }}</option>
                                @foreach (\App\Enums\OrderStatus::cases() as $statusCase)
                                    <option value="{{ $statusCase->value }}" @selected(($filters['status'] ?? '') === $statusCase->value)>
                                        {{ ucfirst(str_replace('_', ' ', $statusCase->value)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="from" class="block text-sm font-medium text-gray-700">{{ __('From') }}</label>
                            <input type="date" name="from" id="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm">
                        </div>
                        <div>
                            <label for="to" class="block text-sm font-medium text-gray-700">{{ __('To') }}</label>
                            <input type="date" name="to" id="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm">
                        </div>
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm hover:bg-indigo-700">
                            {{ __('Filter') }}
                        </button>
                        <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md text-sm hover:bg-gray-300">
                            {{ __('Clear') }}
                        </a>
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 overflow-x-auto">
                    @if ($orders->isEmpty())
                        <p class="text-center text-gray-500">{{ __('No orders found.') }}</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Order ID') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Customer') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Total') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Date') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($orders as $order)
                                    <tr>
                                        <td class="px-4 py-3">#{{ $order->id }}</td>
                                        <td class="px-4 py-3">{{ $order->user->name }}</td>
                                        <td class="px-4 py-3"><x-order-status-badge :status="$order->status" /></td>
                                        <td class="px-4 py-3">&pound;{{ number_format($order->total, 2) }}</td>
                                        <td class="px-4 py-3">{{ $order->created_at->format('M j, Y g:i A') }}</td>
                                        <td class="px-4 py-3">
                                            <a href="{{ route('admin.orders.show', $order) }}" class="text-indigo-600 hover:text-indigo-900">{{ __('View') }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="mt-4">
                            {{ $orders->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
