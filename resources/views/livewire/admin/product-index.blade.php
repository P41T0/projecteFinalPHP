<div>
    <x-admin.tabs />
    <x-page-header :title="__('admin.manage_products')">
        <flux:button variant="primary" icon="plus" :href="route('products.create')" wire:navigate>{{ __('admin.create_product') }}</flux:button>
    </x-page-header>
    <x-admin.flash />

    <form role="search" wire:submit="$refresh" class="mb-4 grid gap-3 sm:grid-cols-[1fr_14rem_12rem]">
        <flux:input type="search" name="q" wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            :label="__('storefront.search')" :placeholder="__('storefront.search_placeholder')" />
        <flux:select wire:model.live="section" :label="__('admin.section')">
            <flux:select.option value="">{{ __('storefront.all_sections') }}</flux:select.option>
            @foreach ($sections as $option)
                <flux:select.option value="{{ $option->id }}">{{ \App\Support\LocalizedCatalogText::name($option) }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="visibility" :label="__('admin.visibility')">
            <flux:select.option value="">{{ __('admin.all') }}</flux:select.option>
            <flux:select.option value="visible">{{ __('admin.only_visible') }}</flux:select.option>
            <flux:select.option value="hidden">{{ __('admin.only_hidden') }}</flux:select.option>
        </flux:select>
    </form>

    @if ($products->isEmpty())
        <x-empty-state :message="__('storefront.no_results')" icon="cube" />
    @else
        <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($products as $product)
                <li wire:key="product-{{ $product->id }}">
                    <a href="{{ route('products.edit', $product) }}" wire:navigate
                        class="flex h-full items-center gap-3 rounded-xl border border-green-200 bg-white p-3 shadow-sm hover:border-green-500 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-green-400">
                        <img class="size-16 shrink-0 rounded-lg object-contain" src="{{ \App\Support\ProductImageUrl::forProduct($product, 'small') }}"
                            alt="" width="64" height="64" loading="lazy" decoding="async">
                        <span class="min-w-0">
                            <span class="block truncate font-semibold">{{ \App\Support\LocalizedCatalogText::name($product) }}</span>
                            <span class="block truncate text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $product->section ? \App\Support\LocalizedCatalogText::name($product->section) : '' }} · {{ $product->price }}€
                            </span>
                            <span @class(['block text-sm', 'text-green-700 dark:text-green-400' => $product->is_visible, 'text-amber-800 dark:text-amber-300' => ! $product->is_visible])>
                                {{ $product->is_visible ? __('admin.visible') : __('admin.hidden') }}
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$products" />
    @endif
</div>
