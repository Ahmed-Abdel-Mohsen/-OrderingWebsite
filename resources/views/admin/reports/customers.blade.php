<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $reportTitle }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('admin.reports._filters')

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-metric-card :label="__('Total Customers')" :value="$insights['totalCustomers']" />
                <x-metric-card :label="__('New Customers')" :value="$insights['newCustomers']" />
                <x-metric-card :label="__('Repeat Order Rate')" :value="$insights['repeatOrderRate'].'%'" />
            </div>
        </div>
    </div>
</x-app-layout>
