<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Review Moderation') }}</h2></x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @foreach (['review.hidden', 'review.restored'] as $flash)
                @if (session($flash))
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session($flash) }}</div>
                @endif
            @endforeach

            <div class="bg-white shadow-sm sm:rounded-lg p-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('User') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Product') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Rating') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Comment') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Visible') }}</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($reviews as $review)
                            <tr>
                                <td class="px-4 py-3">{{ $review->user->name }}</td>
                                <td class="px-4 py-3">{{ $review->product->name }}</td>
                                <td class="px-4 py-3"><x-star-rating :rating="$review->rating" /></td>
                                <td class="px-4 py-3 max-w-xs truncate">{{ $review->comment ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $review->is_visible ? __('Yes') : __('No') }}</td>
                                <td class="px-4 py-3">
                                    @if ($review->is_visible)
                                        <form action="{{ route('admin.reviews.hide', $review) }}" method="POST" class="inline">@csrf @method('PATCH')<button type="submit" class="text-red-600">{{ __('Hide') }}</button></form>
                                    @else
                                        <form action="{{ route('admin.reviews.unhide', $review) }}" method="POST" class="inline">@csrf @method('PATCH')<button type="submit" class="text-green-600">{{ __('Restore') }}</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="mt-4">{{ $reviews->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
