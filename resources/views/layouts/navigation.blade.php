@php
    $user = Auth::user();
    $homeRoute = $user
        ? match (true) {
            $user->hasRole('admin') => route('admin.dashboard'),
            $user->hasRole('kitchen') => route('kitchen.dashboard'),
            $user->hasRole('delivery') => route('delivery.dashboard'),
            default => route('customer.dashboard'),
        }
        : route('menu.index');
@endphp

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ $homeRoute }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @guest
                        <x-nav-link :href="route('menu.index')" :active="request()->routeIs('menu.*')">{{ __('Our Menu') }}</x-nav-link>
                    @endguest

                    @auth
                        @role('customer')
                            <x-nav-link :href="route('menu.index')" :active="request()->routeIs('menu.*')">{{ __('Our Menu') }}</x-nav-link>
                            <x-nav-link :href="route('customer.cart.index')" :active="request()->routeIs('customer.cart.*')">{{ __('Cart') }}</x-nav-link>
                            <x-nav-link :href="route('customer.addresses.index')" :active="request()->routeIs('customer.addresses.*')">{{ __('Addresses') }}</x-nav-link>
                            <x-nav-link :href="route('customer.orders.index')" :active="request()->routeIs('customer.orders.*')">{{ __('Orders') }}</x-nav-link>
                            <x-nav-link :href="route('profile.edit')">{{ __('Profile') }}</x-nav-link>
                        @endrole

                        @role('admin')
                            <x-nav-link :href="route('admin.dashboard')">{{ __('Dashboard') }}</x-nav-link>
                            <x-nav-link :href="route('admin.reports.revenue')" :active="request()->routeIs('admin.reports.*')">{{ __('Reports') }}</x-nav-link>
                            <x-nav-link :href="route('admin.categories.index')" :active="request()->routeIs('admin.categories.*')">{{ __('Categories') }}</x-nav-link>
                            <x-nav-link :href="route('admin.products.index')" :active="request()->routeIs('admin.products.*')">{{ __('Products') }}</x-nav-link>
                            <x-nav-link :href="route('admin.orders.index')" :active="request()->routeIs('admin.orders.*')">{{ __('Orders') }}</x-nav-link>
                            <x-nav-link :href="route('admin.coupons.index')" :active="request()->routeIs('admin.coupons.*')">{{ __('Coupons') }}</x-nav-link>
                            <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">{{ __('Users') }}</x-nav-link>
                            <x-nav-link :href="route('admin.reviews.index')" :active="request()->routeIs('admin.reviews.*')">{{ __('Reviews') }}</x-nav-link>
                            <x-nav-link href="#">{{ __('Settings') }}</x-nav-link>
                        @endrole

                        @role('kitchen')
                            <x-nav-link :href="route('kitchen.dashboard')">{{ __('Kitchen Queue') }}</x-nav-link>
                        @endrole

                        @role('delivery')
                            <x-nav-link :href="route('delivery.dashboard')" :active="request()->routeIs('delivery.dashboard')">{{ __('Delivery Panel') }}</x-nav-link>
                            <x-nav-link :href="route('delivery.history')" :active="request()->routeIs('delivery.history')">{{ __('History') }}</x-nav-link>
                        @endrole
                    @endauth
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6 sm:gap-4">
                <x-cart-badge />
                @auth
                    <x-notification-bell />
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                                <div>{{ Auth::user()->name }}</div>
                                <div class="ms-1">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <div class="space-x-4">
                        <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-gray-900">{{ __('Log in') }}</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="text-sm text-gray-600 hover:text-gray-900">{{ __('Register') }}</a>
                        @endif
                    </div>
                @endauth
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @guest
                <x-responsive-nav-link :href="route('menu.index')">{{ __('Our Menu') }}</x-responsive-nav-link>
            @endguest

            @auth
                @role('customer')
                    <x-responsive-nav-link :href="route('menu.index')">{{ __('Our Menu') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('customer.cart.index')">{{ __('Cart') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('customer.addresses.index')">{{ __('Addresses') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('customer.orders.index')">{{ __('Orders') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('profile.edit')">{{ __('Profile') }}</x-responsive-nav-link>
                @endrole

                @role('admin')
                    <x-responsive-nav-link :href="route('admin.dashboard')">{{ __('Dashboard') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.reports.revenue')">{{ __('Reports') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.categories.index')">{{ __('Categories') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.products.index')">{{ __('Products') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.orders.index')">{{ __('Orders') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.coupons.index')">{{ __('Coupons') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.users.index')">{{ __('Users') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.reviews.index')">{{ __('Reviews') }}</x-responsive-nav-link>
                    <x-responsive-nav-link href="#">{{ __('Settings') }}</x-responsive-nav-link>
                @endrole

                @role('kitchen')
                    <x-responsive-nav-link :href="route('kitchen.dashboard')">{{ __('Kitchen Queue') }}</x-responsive-nav-link>
                @endrole

                @role('delivery')
                    <x-responsive-nav-link :href="route('delivery.dashboard')">{{ __('Delivery Panel') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('delivery.history')">{{ __('History') }}</x-responsive-nav-link>
                @endrole
            @endauth
        </div>

        @auth
            <div class="pt-4 pb-1 border-t border-gray-200">
                <div class="px-4">
                    <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>

                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')">
                        {{ __('Profile') }}
                    </x-responsive-nav-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            </div>
        @else
            <div class="pt-4 pb-1 border-t border-gray-200">
                <div class="mt-3 space-y-1 px-4">
                    <x-responsive-nav-link :href="route('login')">{{ __('Log in') }}</x-responsive-nav-link>
                    @if (Route::has('register'))
                        <x-responsive-nav-link :href="route('register')">{{ __('Register') }}</x-responsive-nav-link>
                    @endif
                </div>
            </div>
        @endauth
    </div>
</nav>
