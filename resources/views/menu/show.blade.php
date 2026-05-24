<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $product->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if (! $product->is_available)
                <div class="mb-6 bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded">
                    {{ __('Currently unavailable') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="md:flex">
                    <div class="md:w-1/2">
                        <x-placeholder-image :image-path="$product->image_path" :alt="$product->name" type="product" class="w-full h-64 md:h-full object-cover" />
                    </div>
                    <div class="p-6 md:w-1/2">
                        <p class="text-sm text-gray-500 mb-2">
                            <a href="{{ route('menu.index') }}" class="text-indigo-600 hover:text-indigo-900">{{ $product->category->name }}</a>
                        </p>
                        <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ $product->name }}</h1>

                        @if ($product->description)
                            <p class="text-gray-600 mb-4">{{ $product->description }}</p>
                        @endif

                        <p class="text-2xl font-semibold text-indigo-600 mb-4">&pound;{{ number_format($product->price, 2) }}</p>

                        @if ($product->preparation_time)
                            <p class="text-sm text-gray-500 mb-6">
                                {{ __('Preparation time: :minutes minutes', ['minutes' => $product->preparation_time]) }}
                            </p>
                        @endif

                        @if ($product->is_available)
                            <button type="button" disabled class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-500 uppercase tracking-widest cursor-not-allowed">
                                {{ __('Add to Cart') }}
                            </button>
                        @endif

                        <div class="mt-6">
                            <a href="{{ route('menu.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">&larr; {{ __('Back to Menu') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
