<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('My Addresses') }}
            </h2>
            <a href="{{ route('customer.addresses.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                {{ __('Add New Address') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @foreach (['address.created', 'address.updated', 'address.deleted'] as $flashKey)
                @if (session($flashKey))
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                        @if ($flashKey === 'address.created') {{ __('Address saved successfully.') }}
                        @elseif ($flashKey === 'address.updated') {{ __('Address updated successfully.') }}
                        @else {{ __('Address deleted successfully.') }}
                        @endif
                    </div>
                @endif
            @endforeach

            @if (session('address.has_orders'))
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    {{ __('Cannot delete this address because it is linked to existing orders.') }}
                </div>
            @endif

            @if ($addresses->isEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 text-center">
                        <p class="mb-4">{{ __('No addresses yet') }}</p>
                        <a href="{{ route('customer.addresses.create') }}" class="text-indigo-600 hover:text-indigo-900">{{ __('Add New Address') }}</a>
                    </div>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($addresses as $address)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <h3 class="font-semibold text-lg text-gray-900">{{ $address->label }}</h3>
                            <p class="text-gray-600 mt-2">{{ $address->address }}</p>
                            <p class="text-gray-600">{{ $address->city }}</p>
                            <p class="text-gray-500 text-sm mt-1">{{ $address->phone }}</p>
                            <div class="mt-4 space-x-3">
                                <a href="{{ route('customer.addresses.edit', $address) }}" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</a>
                                <form action="{{ route('customer.addresses.destroy', $address) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Delete this address?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
