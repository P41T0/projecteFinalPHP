<div>
    <flux:button variant="ghost" icon="arrow-left" :href="route('home')" class="mb-4" wire:navigate>{{ __('cart.continue_shopping') }}</flux:button>

    <div class="grid gap-6 rounded-2xl border border-green-200 bg-white p-4 shadow-sm sm:p-6 lg:grid-cols-2 dark:border-zinc-800 dark:bg-zinc-900">
        <div wire:ignore>
            <x-product-gallery :product="$product" :name="\App\Support\LocalizedCatalogText::name($product)" />
        </div>

        <div class="flex flex-col gap-4">
            <h1 class="text-2xl font-extrabold sm:text-3xl">{{ \App\Support\LocalizedCatalogText::name($product) }}</h1>
            <p class="text-zinc-600 dark:text-zinc-400">{{ \App\Support\LocalizedCatalogText::description($product) }}</p>
            <p class="text-3xl font-bold">
                <span class="sr-only">{{ __('storefront.price') }}: </span><x-price :value="$product->price" />
            </p>

            @if ($product->is_visible && $product->section->is_visible)
                <flux:button variant="primary" color="green" icon="shopping-cart" wire:click="add" class="w-full sm:w-auto sm:self-start">
                    {{ __('storefront.add_to_cart') }}
                </flux:button>
            @else
                <flux:callout icon="information-circle" :text="__('storefront.unavailable_to_order')" />
            @endif

            <section aria-labelledby="stores-title">
                <h2 id="stores-title" class="mb-2 font-semibold">{{ __('storefront.available_stores') }}</h2>
                <ul class="divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    @forelse ($product->stores->sortBy('town') as $store)
                        <li class="flex items-center justify-between gap-3 py-2">
                            @if ($store->pivot->quantity > 0)
                                <span>{{ $store->town }}</span>
                                <flux:badge color="green" size="sm">{{ trans_choice('storefront.available_units', $store->pivot->quantity) }}</flux:badge>
                            @else
                                <span class="text-zinc-500 dark:text-zinc-400">{{ __('storefront.unavailable_at', ['store' => $store->town]) }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="py-2">{{ __('storefront.no_stores') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</div>
