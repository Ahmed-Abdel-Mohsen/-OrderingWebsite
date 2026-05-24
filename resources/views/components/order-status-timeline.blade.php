@props(['histories'])

<div {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <h3 class="font-semibold text-lg mb-4">{{ __('Order Timeline') }}</h3>

    @forelse ($histories as $history)
        <div class="flex gap-4 border-l-2 border-indigo-200 pl-4 pb-4">
            <div class="flex-1">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <x-order-status-badge :status="$history->to_status" />
                    <span class="text-sm text-gray-500">
                        {{ $history->created_at?->format('M j, Y g:i A') }}
                    </span>
                </div>
                <p class="text-sm text-gray-600">
                    {{ __('Updated by :name', ['name' => $history->changedBy?->name ?? __('System')]) }}
                </p>
                @if ($history->note)
                    <p class="text-sm text-gray-700 mt-1 italic">{{ $history->note }}</p>
                @endif
            </div>
        </div>
    @empty
        <p class="text-gray-500 text-sm">{{ __('No status history yet.') }}</p>
    @endforelse
</div>
