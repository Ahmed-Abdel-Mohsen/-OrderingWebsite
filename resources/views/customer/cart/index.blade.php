<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Shopping Cart') }}
            </h2>
            @if ($cartItems->isNotEmpty())
                <a href="{{ route('customer.checkout.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    {{ __('Proceed to Checkout') }}
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('cart.added'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ __(':product added to cart.', ['product' => session('cart.added')]) }}
                </div>
            @endif

            @if (session('cart.updated'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ __('Cart updated.') }}
                </div>
            @endif

            @if (session('cart.removed'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ __('Item removed from cart.') }}
                </div>
            @endif

            @if ($cartItems->isEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 text-center">
                        <p class="mb-4">{{ __('Cart is empty') }}</p>
                        <a href="{{ route('menu.index') }}" class="text-indigo-600 hover:text-indigo-900">{{ __('Browse the menu') }}</a>
                    </div>
                </div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Product') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Unit Price') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Quantity') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Line Total') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($cartItems as $item)
                                    <tr>
                                        <td class="px-4 py-3">{{ $item->product->name }}</td>
                                        <td class="px-4 py-3">&pound;{{ number_format($item->unit_price, 2) }}</td>
                                        <td class="px-4 py-3">
                                            <form action="{{ route('customer.cart.update', $item) }}" method="POST" x-data="{ qty: {{ $item->quantity }} }">
                                                @csrf
                                                @method('PATCH')
                                                <div class="flex items-center gap-2">
                                                    <button type="button" @click="if (qty > 1) qty--" class="px-2 py-1 border rounded text-sm">−</button>
                                                    <input type="number" name="quantity" x-model="qty" min="1" max="99" class="w-16 text-center border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                    <button type="button" @click="if (qty < 99) qty++" class="px-2 py-1 border rounded text-sm">+</button>
                                                    <button type="submit" class="text-sm text-indigo-600 hover:text-indigo-900">{{ __('Update') }}</button>
                                                </div>
                                            </form>
                                        </td>
                                        <td class="px-4 py-3">&pound;{{ number_format($item->line_total, 2) }}</td>
                                        <td class="px-4 py-3">
                                            <form action="{{ route('customer.cart.destroy', $item) }}" method="POST" onsubmit="return confirm('{{ __('Remove this item?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900">{{ __('Remove') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="mt-6 border-t pt-4 max-w-sm ms-auto space-y-2">
                            <div class="flex justify-between">
                                <span>{{ __('Subtotal') }}</span>
                                <span>&pound;{{ number_format($subtotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>{{ __('Delivery Fee') }}</span>
                                <span>&pound;{{ number_format($deliveryFee, 2) }}</span>
                            </div>
                            <div class="flex justify-between font-semibold text-lg border-t pt-2">
                                <span>{{ __('Total') }}</span>
                                <span>&pound;{{ number_format($total, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
