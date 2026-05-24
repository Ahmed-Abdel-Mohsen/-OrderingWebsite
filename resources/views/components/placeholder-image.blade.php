@props(['imagePath' => null, 'alt' => '', 'type' => 'product'])

@if ($imagePath)
    <img src="{{ Storage::disk('public')->url($imagePath) }}" alt="{{ $alt }}" {{ $attributes->class('block max-w-full object-cover') }}>
@else
    <img src="{{ asset($type === 'category' ? 'images/placeholder-category.svg' : 'images/placeholder-product.svg') }}" alt="{{ $alt }}" {{ $attributes->class('block max-w-full object-cover') }}>
@endif
