<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $product->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if (session('cart.added'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ __(':product added to cart.', ['product' => session('cart.added')]) }}
                </div>
            @endif

            @if (session('checkout.empty_cart'))
                <div class="mb-4 bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded">
                    {{ __('Your cart is empty.') }}
                </div>
            @endif

            @if (! $product->is_available)
                <div class="mb-6 bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded">
                    {{ __('Currently unavailable') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="md:flex">
                    <div class="md:w-1/2">
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-64 md:h-full object-cover">
                    </div>
                    <div class="p-6 md:w-1/2">
                        <p class="text-sm text-gray-500 mb-2">
                            <a href="{{ route('menu.index') }}" class="text-indigo-600 hover:text-indigo-900">{{ $product->category->name }}</a>
                        </p>
                        <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $product->name }}</h1>

                        @if ($averageRating > 0)
                            <div class="flex items-center gap-2 mb-4">
                                <x-star-rating :rating="$averageRating" />
                                <span class="text-sm text-gray-500">({{ number_format($averageRating, 1) }})</span>
                            </div>
                        @endif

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
                            <form action="{{ route('customer.cart.store') }}" method="POST" class="flex items-center gap-3">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                                    {{ __('Add to Cart') }}
                                </button>
                            </form>
                        @endif

                        <div class="mt-6">
                            <a href="{{ route('menu.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">&larr; {{ __('Back to Menu') }}</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h2 class="text-lg font-semibold mb-4">{{ __('Customer Reviews') }}</h2>
                    @forelse ($reviews as $review)
                        <div class="border-b last:border-0 py-4">
                            <div class="flex items-center gap-2 mb-2">
                                <x-star-rating :rating="$review->rating" />
                                <span class="text-sm font-medium text-gray-700">{{ $review->user->name }}</span>
                                <span class="text-xs text-gray-400">{{ $review->created_at->format('M j, Y') }}</span>
                            </div>
                            @if ($review->comment)
                                <p class="text-gray-600 text-sm">{{ $review->comment }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-gray-500">{{ __('No reviews yet.') }}</p>
                    @endforelse
                    <div class="mt-4">{{ $reviews->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
