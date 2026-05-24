<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Coupons') }}</h2>
            <a href="{{ route('admin.coupons.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase rounded-md hover:bg-indigo-700">{{ __('Add Coupon') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @foreach (['coupon.created', 'coupon.updated', 'coupon.deleted'] as $flash)
                @if (session($flash))
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session($flash) }}</div>
                @endif
            @endforeach

            <div class="bg-white shadow-sm sm:rounded-lg p-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Code') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Type') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Value') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Expires') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Used') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Active') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($coupons as $coupon)
                            <tr>
                                <td class="px-4 py-3 font-mono">{{ $coupon->code }}</td>
                                <td class="px-4 py-3">{{ ucfirst($coupon->discount_type) }}</td>
                                <td class="px-4 py-3">{{ $coupon->discount_type === 'percentage' ? $coupon->value.'%' : '£'.number_format($coupon->value, 2) }}</td>
                                <td class="px-4 py-3">{{ $coupon->expires_at?->format('M j, Y') ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $coupon->times_used }}{{ $coupon->usage_limit ? '/'.$coupon->usage_limit : '' }}</td>
                                <td class="px-4 py-3">{{ $coupon->is_active ? __('Yes') : __('No') }}</td>
                                <td class="px-4 py-3 space-x-2">
                                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</a>
                                    <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Delete this coupon?') }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-3 text-gray-500">{{ __('No coupons yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $coupons->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
