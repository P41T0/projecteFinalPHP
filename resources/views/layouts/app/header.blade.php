<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-green-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <flux:header container class="border-b border-green-200 bg-white/95 shadow-sm backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/95">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />

            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('account.dashboard') }}
                </flux:navbar.item>
                @auth
                    <flux:navbar.item icon="envelope" :href="route('contacte')" :current="request()->routeIs('contacte')" wire:navigate>
                        {{ __('storefront.contact') }}
                    </flux:navbar.item>
                    @if (auth()->user()->isAdmin())
                        <flux:navbar.item icon="wrench-screwdriver" :href="route('botigues.select')" :current="request()->routeIs('botigues.*', 'productes.*', 'seccions.*', 'modifElems')" wire:navigate>
                            {{ __('storefront.administration') }}
                        </flux:navbar.item>
                    @endif
                @endauth
            </flux:navbar>

            <flux:spacer />

            <x-language-switcher />

            <x-desktop-user-menu />
        </flux:header>

        {{-- Mobile Menu --}}
        <flux:sidebar collapsible="mobile" sticky class="lg:hidden border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('account.platform')">
                    <flux:sidebar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('account.dashboard')  }}
                    </flux:sidebar.item>
                    @auth
                        <flux:sidebar.item icon="envelope" :href="route('contacte')" :current="request()->routeIs('contacte')" wire:navigate>
                            {{ __('storefront.contact') }}
                        </flux:sidebar.item>
                        @if (auth()->user()->isAdmin())
                            <flux:sidebar.item icon="wrench-screwdriver" :href="route('botigues.select')" :current="request()->routeIs('botigues.*', 'productes.*', 'seccions.*', 'modifElems')" wire:navigate>
                                {{ __('storefront.administration') }}
                            </flux:sidebar.item>
                        @endif
                    @endauth
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <div class="p-3">
                <x-language-switcher />
            </div>

            <flux:spacer />
        </flux:sidebar>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
