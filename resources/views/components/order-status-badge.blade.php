@props(['status'])

@php
    $value = $status instanceof \App\Enums\OrderStatus ? $status->value : (string) $status;
    $label = ucfirst(str_replace('_', ' ', $value));
    $classes = match ($value) {
        'pending' => 'bg-yellow-100 text-yellow-800',
        'confirmed' => 'bg-blue-100 text-blue-800',
        'preparing' => 'bg-orange-100 text-orange-800',
        'ready_for_delivery' => 'bg-purple-100 text-purple-800',
        'out_for_delivery' => 'bg-indigo-100 text-indigo-800',
        'delivered' => 'bg-green-100 text-green-800',
        'cancelled' => 'bg-red-100 text-red-800',
        default => 'bg-gray-100 text-gray-800',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex px-2 py-1 text-xs font-semibold rounded-full {$classes}"]) }}>
    {{ __($label) }}
</span>
