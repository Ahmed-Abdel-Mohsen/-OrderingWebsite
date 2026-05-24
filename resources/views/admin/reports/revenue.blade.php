<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $reportTitle }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('admin.reports._filters')

            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                <canvas id="reportChart" height="100"></canvas>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Period') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Revenue') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($tableRows as $row)
                            <tr>
                                <td class="px-4 py-3">{{ $row['period'] }}</td>
                                <td class="px-4 py-3">&pound;{{ number_format($row['revenue'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-3 text-gray-500">{{ __('No data for this period.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            new Chart(document.getElementById('reportChart'), {
                type: 'bar',
                data: {
                    labels: @json($chartData['labels'] ?? []),
                    datasets: [{ label: '{{ __('Revenue') }}', data: @json($chartData['values'] ?? []), backgroundColor: '#6366f1' }]
                },
                options: { responsive: true, scales: { y: { beginAtZero: true } } }
            });
        </script>
    @endpush
</x-app-layout>
