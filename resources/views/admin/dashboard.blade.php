<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Admin Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('From') }}</label>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('To') }}</label>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm">
                </div>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">{{ __('Apply') }}</button>
                <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900">{{ __('Reset') }}</a>
            </form>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-metric-card :label="__('Daily Sales')" :value="'£'.number_format($metrics['dailySales'], 2)" />
                <x-metric-card :label="__('Monthly Revenue')" :value="'£'.number_format($metrics['monthlyRevenue'], 2)" />
                <x-metric-card :label="__('Active Orders')" :value="$metrics['activeOrders']" />
                <x-metric-card :label="__('Customers')" :value="$metrics['customerCount']" />
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ __('Top Selling Products') }}</h3>
                    @if ($metrics['topProducts']->isEmpty())
                        <p class="text-gray-500">{{ __('No product sales in the selected period.') }}</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Product') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Units Sold') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($metrics['topProducts'] as $product)
                                    <tr>
                                        <td class="px-4 py-3">{{ $product->name }}</td>
                                        <td class="px-4 py-3">{{ $product->quantity_sold }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
