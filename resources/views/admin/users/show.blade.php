<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $user->name }}</h2>
            <a href="{{ route('admin.users.index') }}" class="text-sm text-indigo-600">{{ __('Back to Users') }}</a>
        </div>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('user.role_updated'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('user.role_updated') }}</div>
            @endif
            @if (session('user.last_admin'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('user.last_admin') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <p><strong>{{ __('Email') }}:</strong> {{ $user->email }}</p>
                <p class="mt-2"><strong>{{ __('Current Role') }}:</strong> {{ $user->getRoleNames()->first() ?? '—' }}</p>
                <p class="mt-2"><strong>{{ __('Orders') }}:</strong> {{ $user->orders_count }}</p>
                <p class="mt-2"><strong>{{ __('Registered') }}:</strong> {{ $user->created_at->format('M j, Y') }}</p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 max-w-md">
                <h3 class="font-semibold mb-4">{{ __('Change Role') }}</h3>
                <form action="{{ route('admin.users.updateRole', $user) }}" method="POST" class="space-y-4">
                    @csrf @method('PATCH')
                    <select name="role" class="w-full rounded-md border-gray-300 shadow-sm">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected($user->hasRole($role))>{{ ucfirst($role) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('role')" />
                    <x-primary-button>{{ __('Update Role') }}</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
