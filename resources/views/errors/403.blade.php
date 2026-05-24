@php
    $role = Auth::user()->getRoleNames()->first();
    $dashboardRoute = match ($role) {
        'admin' => route('admin.dashboard'),
        'kitchen' => route('kitchen.dashboard'),
        'delivery' => route('delivery.dashboard'),
        default => route('customer.dashboard'),
    };
@endphp

<x-guest-layout>
    <div class="text-center">
        <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ __('Access Denied') }}</h1>
        <p class="text-gray-600 mb-6">{{ __('You do not have permission to access this page.') }}</p>
        <a href="{{ $dashboardRoute }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
            {{ __('Back to My Dashboard') }}
        </a>
    </div>
</x-guest-layout>
