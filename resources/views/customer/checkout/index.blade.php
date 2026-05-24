<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Checkout') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('payment.cancelled'))
                <div class="mb-4 bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded">
                    {{ session('payment.cancelled') }}
                </div>
            @endif

            @if (session('coupon.applied'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ __('Coupon :code applied.', ['code' => session('coupon.applied')]) }}
                </div>
            @endif

            @if (session('coupon.removed'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ __('Coupon removed.') }}
                </div>
            @endif

            @if (session('coupon.invalid'))
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    {{ session('coupon.invalid') }}
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="font-semibold text-lg mb-4">{{ __('Order Summary') }}</h3>
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Product') }}</th>
                                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Qty') }}</th>
                                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Unit Price') }}</th>
                                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Line Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($cartItems as $item)
                                        <tr>
                                            <td class="px-2 py-2">{{ $item->product->name }}</td>
                                            <td class="px-2 py-2">{{ $item->quantity }}</td>
                                            <td class="px-2 py-2">&pound;{{ number_format($item->unit_price, 2) }}</td>
                                            <td class="px-2 py-2">&pound;{{ number_format($item->line_total, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="font-semibold text-lg mb-4">{{ __('Coupon') }}</h3>
                            @if ($coupon)
                                <div class="flex items-center justify-between mb-4">
                                    <span class="text-green-700">{{ __('Applied: :code', ['code' => $coupon->code]) }}</span>
                                    <form action="{{ route('customer.checkout.removeCoupon') }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:text-red-900">{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            @else
                                <form action="{{ route('customer.checkout.coupon') }}" method="POST" class="flex gap-2">
                                    @csrf
                                    <x-text-input name="coupon_code" type="text" class="block w-full" placeholder="{{ __('Enter coupon code') }}" />
                                    <x-primary-button>{{ __('Apply') }}</x-primary-button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <form action="{{ route('customer.checkout.store') }}" method="POST" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        @csrf

                        <div class="p-6 space-y-6">
                            <div>
                                <h3 class="font-semibold text-lg mb-4">{{ __('Delivery Address') }}</h3>
                                @if ($addresses->isEmpty())
                                    <p class="text-gray-600 mb-2">{{ __('You have no saved addresses.') }}</p>
                                    <a href="{{ route('customer.addresses.create') }}" class="text-indigo-600 hover:text-indigo-900">{{ __('Add new address') }}</a>
                                @else
                                    <select name="address_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                        <option value="">{{ __('Select an address') }}</option>
                                        @foreach ($addresses as $address)
                                            <option value="{{ $address->id }}" @selected(old('address_id') == $address->id)>
                                                {{ $address->label }} — {{ $address->address }}, {{ $address->city }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-2" :messages="$errors->get('address_id')" />
                                    <a href="{{ route('customer.addresses.create') }}" class="inline-block mt-2 text-sm text-indigo-600 hover:text-indigo-900">{{ __('Add new address') }}</a>
                                @endif
                            </div>

                            <div>
                                <h3 class="font-semibold text-lg mb-2">{{ __('Payment Method') }}</h3>
                                <div class="space-y-2">
                                    <label class="flex items-center gap-2">
                                        <input type="radio" name="payment_method" value="cash_on_delivery" @checked(old('payment_method', 'cash_on_delivery') === 'cash_on_delivery') class="text-indigo-600 focus:ring-indigo-500">
                                        <span>{{ __('Cash on Delivery') }}</span>
                                    </label>
                                    <label class="flex items-center gap-2">
                                        <input type="radio" name="payment_method" value="stripe" @checked(old('payment_method') === 'stripe') class="text-indigo-600 focus:ring-indigo-500">
                                        <span>{{ __('Pay with Card (Stripe)') }}</span>
                                    </label>
                                </div>
                                <x-input-error class="mt-2" :messages="$errors->get('payment_method')" />
                            </div>

                            @if ($coupon)
                                <input type="hidden" name="coupon_code" value="{{ $coupon->code }}">
                            @endif

                            <div>
                                <x-input-label for="notes" :value="__('Order Notes (optional)')" />
                                <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                                <x-input-error class="mt-2" :messages="$errors->get('notes')" />
                            </div>

                            <div class="border-t pt-4 space-y-2">
                                <div class="flex justify-between">
                                    <span>{{ __('Subtotal') }}</span>
                                    <span>&pound;{{ number_format($subtotal, 2) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>{{ __('Delivery Fee') }}</span>
                                    <span>&pound;{{ number_format($deliveryFee, 2) }}</span>
                                </div>
                                @if ($discount > 0)
                                    <div class="flex justify-between text-green-700">
                                        <span>{{ __('Discount') }}</span>
                                        <span>-&pound;{{ number_format($discount, 2) }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between font-semibold text-lg border-t pt-2">
                                    <span>{{ __('Total') }}</span>
                                    <span>&pound;{{ number_format($total, 2) }}</span>
                                </div>
                            </div>

                            <x-primary-button class="w-full justify-center" @disabled($addresses->isEmpty())>
                                {{ __('Place Order') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
