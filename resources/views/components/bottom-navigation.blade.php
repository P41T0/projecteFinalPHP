@php
    $items = [
        ['route' => 'home', 'active' => ['home', 'dashboard', 'catalog.*'], 'icon' => 'squares-2x2', 'label' => __('storefront.catalog')],
        ['route' => 'cart.show', 'active' => ['cart.*'], 'icon' => 'shopping-cart', 'label' => __('cart.navigation')],
        auth()->check()
            ? ['route' => 'orders.history', 'active' => ['orders.*'], 'icon' => 'clock', 'label' => __('cart.history')]
            : ['route' => 'login', 'active' => ['login'], 'icon' => 'user-circle', 'label' => __('account.log_in_button')],
    ];
@endphp

<nav class="pb-safe fixed inset-x-0 bottom-0 z-20 border-t border-zinc-200 bg-white/95 backdrop-blur lg:hidden dark:border-zinc-800 dark:bg-zinc-900/95"
    aria-label="{{ __('storefront.mobile_navigation') }}" data-test="bottom-navigation">
    <ul class="grid grid-cols-4">
        @foreach ($items as $item)
            @php($current = request()->routeIs(...$item['active']))
            <li>
                <a href="{{ route($item['route']) }}" wire:navigate @if ($current) aria-current="page" @endif
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 px-1 text-center text-[0.6875rem] leading-tight text-zinc-600 aria-[current=page]:text-green-700 dark:text-zinc-400 dark:aria-[current=page]:text-green-400">
                    <span class="relative">
                        <flux:icon :name="$item['icon']" class="size-5" />
                        @if ($item['route'] === 'cart.show')
                            <span class="absolute -top-2 left-3">
                                <livewire:storefront.cart-count key="mobile-cart-count" />
                            </span>
                        @endif
                    </span>
                    <span class="line-clamp-1">{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
        <li>
            <button type="button" x-data x-on:click="$dispatch('flux-sidebar-toggle')"
                class="flex min-h-14 w-full flex-col items-center justify-center gap-0.5 px-1 text-[0.6875rem] leading-tight text-zinc-600 dark:text-zinc-400">
                <flux:icon name="bars-3" class="size-5" />
                <span>{{ __('storefront.menu') }}</span>
            </button>
        </li>
    </ul>
</nav>
