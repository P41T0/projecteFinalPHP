<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-green-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-green-800 dark:focus:bg-zinc-900 dark:focus:text-green-300">{{ __('storefront.skip_to_content') }}</a>
        <flux:sidebar sticky collapsible="mobile" class="border-e border-green-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('home') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('account.platform')" class="grid">
                    <flux:sidebar.item icon="squares-2x2" :href="route('home')" :current="request()->routeIs('home', 'dashboard', 'catalog.*')" wire:navigate>
                        {{ __('storefront.catalog') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="shopping-cart" :href="route('cart.show')" :current="request()->routeIs('cart.*')" wire:navigate>
                        <span class="flex items-center justify-between gap-2">{{ __('cart.navigation') }} <livewire:storefront.cart-count key="sidebar-cart-count" /></span>
                    </flux:sidebar.item>
                    @auth
                        <flux:sidebar.item icon="clock" :href="route('orders.history')" :current="request()->routeIs('orders.*')" wire:navigate>
                            {{ __('cart.history') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="envelope" :href="route('contact')" :current="request()->routeIs('contact')" wire:navigate>
                            {{ __('storefront.contact') }}
                        </flux:sidebar.item>
                    @endauth
                </flux:sidebar.group>
                @if (auth()->user()?->isAdmin())
                    <flux:sidebar.group :heading="__('storefront.administration')" class="mt-4 grid">
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('admin.orders.pending')" :current="request()->routeIs('admin.orders.*')" wire:navigate>
                            {{ __('cart.pending_orders') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="server-stack" :href="route('admin.queue')" wire:navigate>
                            {{ __('admin.queue_status') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="wrench-screwdriver" :href="route('stores.index')" :current="request()->routeIs('stores.*', 'products.*', 'sections.*')" wire:navigate>
                            {{ __('storefront.administration') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <div class="mt-3 px-3">
                <x-language-switcher />
            </div>

            <flux:spacer />

            @auth
                <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
            @else
                <x-desktop-user-menu class="hidden lg:block" :name="__('account.log_in_button')" />
            @endauth
        </flux:sidebar>

        <flux:header sticky class="border-b border-green-200 bg-white/95 backdrop-blur lg:hidden dark:border-zinc-800 dark:bg-zinc-900/95">
            <x-app-logo href="{{ route('home') }}" wire:navigate />

            <flux:spacer />

            <x-language-switcher />

            @auth
                <flux:dropdown position="top" align="end">
                    <flux:profile
                        :initials="auth()->user()->initials()"
                        icon-trailing="chevron-down"
                    />

                    <flux:menu>
                        <flux:menu.radio.group>
                            <div class="p-0 text-sm font-normal">
                                <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                    <flux:avatar
                                        :name="auth()->user()->name"
                                        :initials="auth()->user()->initials()"
                                    />

                                    <div class="grid flex-1 text-start text-sm leading-tight">
                                        <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                        <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                    </div>
                                </div>
                            </div>
                        </flux:menu.radio.group>

                        <flux:menu.separator />

                        <flux:menu.radio.group>
                            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                                {{ __('account.settings') }}
                            </flux:menu.item>
                        </flux:menu.radio.group>

                        <flux:menu.separator />

                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item
                                as="button"
                                type="submit"
                                icon="arrow-right-start-on-rectangle"
                                class="w-full cursor-pointer"
                                data-test="logout-button"
                            >
                                {{ __('account.log_out') }}
                            </flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            @endauth
        </flux:header>

        {{ $slot }}

        <x-bottom-navigation />
        <x-toasts />

        @fluxScripts(['nonce' => request()->attributes->get('csp_nonce')])
    </body>
</html>
