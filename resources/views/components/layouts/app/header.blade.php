<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-green-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <flux:header container class="border-b border-green-200 bg-white/95 shadow-sm backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/95">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <a href="{{ route('inici') }}" class="ms-2 me-5 flex items-center space-x-2 rtl:space-x-reverse lg:ms-0" wire:navigate>
                <x-app-logo />
            </a>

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

            @if(Auth::check())
            {{-- Desktop User Menu --}}
            <flux:dropdown position="top" align="end">
                <flux:profile
                    class="cursor-pointer"
                    :initials="auth()->user()->initials()"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>{{ __('account.settings') }}</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full" data-test="logout-button">
                            {{ __('account.log_out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
            @else
            <flux:navbar>
                <flux:navbar.item :href="route('login')" :current="request()->routeIs('login')" wire:navigate>
                    {{ __('account.log_in') }}
                </flux:navbar.item>
</flux:navbar>
            @endif
        </flux:header>

        {{-- Mobile Menu --}}
        <flux:sidebar stashable sticky class="lg:hidden border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('inici') }}" class="ms-1 flex items-center space-x-2 rtl:space-x-reverse" wire:navigate>
                <x-app-logo />
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group :heading="__('account.platform')">
                    <flux:navlist.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('account.dashboard') }}
                    </flux:navlist.item>
                    @auth
                        <flux:navlist.item icon="envelope" :href="route('contacte')" :current="request()->routeIs('contacte')" wire:navigate>
                            {{ __('storefront.contact') }}
                        </flux:navlist.item>
                        @if (auth()->user()->isAdmin())
                            <flux:navlist.item icon="wrench-screwdriver" :href="route('botigues.select')" :current="request()->routeIs('botigues.*', 'productes.*', 'seccions.*', 'modifElems')" wire:navigate>
                                {{ __('storefront.administration') }}
                            </flux:navlist.item>
                        @endif
                    @endauth
                </flux:navlist.group>
            </flux:navlist>

            <div class="p-3">
                <x-language-switcher />
            </div>

            <flux:spacer />
        </flux:sidebar>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
