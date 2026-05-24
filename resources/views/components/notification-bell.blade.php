@auth
    @php $unreadCount = auth()->user()->unreadNotifications()->count(); @endphp
    <div x-data="{ count: {{ $unreadCount }} }" class="relative">
        <a href="{{ route('notifications.index') }}" class="relative text-gray-500 hover:text-gray-700">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
            <span x-show="count > 0" x-text="count > 9 ? '9+' : count" class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center"></span>
        </a>
    </div>

    @if (config('broadcasting.default') !== 'null')
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    if (! window.Echo) return;

                    window.Echo.private('user.{{ auth()->id() }}')
                        .listen('.notification.received', () => {
                            const badge = document.querySelector('[x-data] [x-show]');
                            if (badge && window.Alpine) {
                                const el = badge.closest('[x-data]');
                                if (el) {
                                    const data = Alpine.$data(el);
                                    if (data) data.count = (data.count || 0) + 1;
                                }
                            } else {
                                window.location.reload();
                            }
                        });
                });
            </script>
        @endpush
    @endif
@endauth
