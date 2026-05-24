<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Our Menu') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{
        activeCategory: 'all',
        search: '',
        matchesSearch(name, description) {
            if (!this.search.trim()) return true;
            const term = this.search.toLowerCase();
            return name.toLowerCase().includes(term) || (description && description.toLowerCase().includes(term));
        },
        isVisible(categorySlug, name, description) {
            const categoryMatch = this.activeCategory === 'all' || this.activeCategory === categorySlug;
            return categoryMatch && this.matchesSearch(name, description);
        },
        hasVisibleProducts() {
            return [...this.$root.querySelectorAll('[data-product-card]')].some(el => el.offsetParent !== null);
        }
    }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-6">
                <input
                    type="search"
                    x-model="search"
                    placeholder="{{ __('Search dishes...') }}"
                    class="w-full max-w-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                >
            </div>

            <div class="mb-6 flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="activeCategory = 'all'"
                    :class="activeCategory === 'all' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50'"
                    class="px-4 py-2 rounded-md text-sm font-medium border border-gray-300"
                >
                    {{ __('All') }}
                </button>
                @foreach ($categories as $category)
                    <button
                        type="button"
                        @click="activeCategory = '{{ $category->slug }}'"
                        :class="activeCategory === '{{ $category->slug }}' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-md text-sm font-medium border border-gray-300"
                    >
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach ($categories as $category)
                    @foreach ($category->products as $product)
                        <a
                            href="{{ route('menu.show', $product) }}"
                            data-product-card
                            x-show="isVisible('{{ $category->slug }}', {{ json_encode($product->name) }}, {{ json_encode($product->description ?? '') }})"
                            class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow"
                        >
                            <x-placeholder-image :image-path="$product->image_path" :alt="$product->name" type="product" class="w-full h-40 object-cover" />
                            <div class="p-4">
                                <h3 class="font-semibold text-gray-900">{{ $product->name }}</h3>
                                <p class="text-sm text-gray-500 mt-1 line-clamp-2">{{ $product->description }}</p>
                                <p class="text-indigo-600 font-semibold mt-2">&pound;{{ number_format($product->price, 2) }}</p>
                            </div>
                        </a>
                    @endforeach
                @endforeach
            </div>

            <p
                x-show="search.trim() !== '' && [...$root.querySelectorAll('[data-product-card]')].every(el => el.offsetParent === null)"
                x-cloak
                class="text-center text-gray-500 py-12"
            >
                {{ __('No dishes found. Try a different search.') }}
            </p>
        </div>
    </div>
</x-app-layout>
