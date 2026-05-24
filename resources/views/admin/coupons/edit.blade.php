<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Edit Coupon') }}</h2></x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 max-w-lg">
                <form action="{{ route('admin.coupons.update', $coupon) }}" method="POST" class="space-y-6">
                    @csrf @method('PUT')
                    @include('admin.coupons._form', ['coupon' => $coupon])
                    <x-primary-button>{{ __('Update Coupon') }}</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
