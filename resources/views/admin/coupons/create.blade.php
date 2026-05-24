<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Create Coupon') }}</h2></x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 max-w-lg">
                <form action="{{ route('admin.coupons.store') }}" method="POST" class="space-y-6">
                    @csrf
                    @include('admin.coupons._form')
                    <x-primary-button>{{ __('Create Coupon') }}</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
