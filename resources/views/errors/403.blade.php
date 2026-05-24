@php
    $dashboardRoute = Auth::check()
        ? match (true) {
            Auth::user()->hasRole('admin') => route('admin.dashboard'),
            Auth::user()->hasRole('kitchen') => route('kitchen.dashboard'),
            Auth::user()->hasRole('delivery') => route('delivery.dashboard'),
            default => route('customer.dashboard'),
        }
        : route('menu.index');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Access Denied') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 text-center">
                    <p class="mb-6">{{ __('You do not have permission to access this page.') }}</p>
                    <a href="{{ $dashboardRoute }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                        {{ Auth::check() ? __('Back to My Dashboard') : __('Back to Menu') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
