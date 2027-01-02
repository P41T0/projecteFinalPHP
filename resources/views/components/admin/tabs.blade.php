@php
    $tabs = [
        ['route' => 'stores.index', 'pattern' => 'stores.*', 'label' => __('admin.manage_stores'), 'icon' => 'building-storefront'],
        ['route' => 'products.index', 'pattern' => 'products.*', 'label' => __('admin.manage_products'), 'icon' => 'cube'],
        ['route' => 'sections.index', 'pattern' => 'sections.*', 'label' => __('admin.manage_sections'), 'icon' => 'rectangle-stack'],
        ['route' => 'admin.orders.pending', 'pattern' => 'admin.orders.*', 'label' => __('cart.pending_orders'), 'icon' => 'clipboard-document-list'],
        ['route' => 'admin.queue', 'pattern' => 'admin.queue', 'label' => __('admin.queue_status'), 'icon' => 'server-stack'],
    ];
@endphp

<nav class="-mx-4 mb-6 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="{{ __('storefront.administration') }}">
    <ul class="flex w-max gap-2 p-1 sm:w-auto sm:flex-wrap">
        @foreach ($tabs as $tab)
            <li>
                <flux:button size="sm" :icon="$tab['icon']" :variant="request()->routeIs($tab['pattern']) ? 'primary' : 'filled'"
                    :href="route($tab['route'])" :aria-current="request()->routeIs($tab['pattern']) ? 'page' : false" wire:navigate>
                    {{ $tab['label'] }}
                </flux:button>
            </li>
        @endforeach
    </ul>
</nav>
