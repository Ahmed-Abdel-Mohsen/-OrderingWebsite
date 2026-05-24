<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Notifications') }}</h2></x-slot>
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif

            <div class="mb-4 flex justify-end">
                <form action="{{ route('notifications.readAll') }}" method="POST">@csrf<button type="submit" class="text-sm text-indigo-600 hover:text-indigo-900">{{ __('Mark all as read') }}</button></form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg divide-y">
                @forelse ($notifications as $notification)
                    @php $data = $notification->data; @endphp
                    <div class="p-4 {{ $notification->read_at ? 'bg-white' : 'bg-indigo-50' }}">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-medium text-gray-900">{{ $data['title'] ?? __('Notification') }}</p>
                                <p class="text-sm text-gray-600 mt-1">{{ $data['message'] ?? '' }}</p>
                                <p class="text-xs text-gray-400 mt-2">{{ $notification->created_at->diffForHumans() }}</p>
                                @if (! empty($data['url']))
                                    <a href="{{ $data['url'] }}" class="text-sm text-indigo-600 mt-2 inline-block">{{ __('View details') }}</a>
                                @endif
                            </div>
                            @unless ($notification->read_at)
                                <form action="{{ route('notifications.read', $notification->id) }}" method="POST">@csrf @method('PATCH')<button type="submit" class="text-xs text-gray-500 hover:text-gray-700">{{ __('Mark read') }}</button></form>
                            @endunless
                        </div>
                    </div>
                @empty
                    <p class="p-6 text-gray-500">{{ __('No notifications yet.') }}</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $notifications->links() }}</div>
        </div>
    </div>
</x-app-layout>
