<div>
    <x-page-header :title="__('storefront.catalog')" />

    <form role="search" wire:submit="$refresh" class="mb-4 grid gap-3 sm:grid-cols-[1fr_14rem_14rem]">
        <flux:input type="search" name="q" wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            :label="__('storefront.search')" :placeholder="__('storefront.search_placeholder')" />
        <flux:select wire:model.live="section" :label="__('storefront.section_filter')">
            <flux:select.option value="">{{ __('storefront.all_sections') }}</flux:select.option>
            @foreach ($sections as $option)
                <flux:select.option value="{{ $option['id'] }}">{{ \App\Support\LocalizedCatalogText::name($option) }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="sort" :label="__('storefront.sort')">
            <flux:select.option value="default">{{ __('storefront.sort_default') }}</flux:select.option>
            <flux:select.option value="price_asc">{{ __('storefront.sort_price_asc') }}</flux:select.option>
            <flux:select.option value="price_desc">{{ __('storefront.sort_price_desc') }}</flux:select.option>
            <flux:select.option value="name">{{ __('storefront.sort_name') }}</flux:select.option>
        </flux:select>
    </form>

    @if ($filtering)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-zinc-600 dark:text-zinc-400" role="status">{{ trans_choice('storefront.results', $results->total()) }}</p>
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">{{ __('storefront.clear_filters') }}</flux:button>
        </div>

        @if ($results->isEmpty())
            <x-empty-state :message="__('storefront.no_results')" icon="magnifying-glass" />
        @else
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
                @foreach ($results as $product)
                    <li wire:key="result-{{ $product['id'] }}">
                        <x-product-card
                            :priority="$loop->index < 4"
                            :name="\App\Support\LocalizedCatalogText::name($product)"
                            :price="$product['price']"
                            :image="$product['image_url'] ?? \App\Support\ProductImageUrl::forProduct($product)"
                            :href="route('catalog.product', $product['id'])" />
                    </li>
                @endforeach
            </ul>
            <x-pagination :paginator="$results" />
        @endif
    @else
        @if ($sections !== [])
            <nav class="sticky top-14 z-10 -mx-6 mb-6 overflow-x-auto bg-green-50/95 px-6 py-2 backdrop-blur lg:top-0 dark:bg-zinc-950/95"
                aria-label="{{ __('storefront.sections_navigation') }}">
                <ul class="flex w-max gap-2">
                    @foreach ($sections as $item)
                        <li>
                            <a href="#section-{{ $item['id'] }}"
                                class="block rounded-full border border-green-300 bg-white px-4 py-1.5 text-sm font-medium whitespace-nowrap hover:bg-green-100 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:bg-zinc-800">
                                {{ \App\Support\LocalizedCatalogText::name($item) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="space-y-10">
            @forelse ($sections as $item)
                @php($visibleProducts = array_values(array_filter($item['products'], fn (array $product): bool => (bool) $product['is_visible'])))
                <section id="section-{{ $item['id'] }}" class="scroll-mt-28 lg:scroll-mt-16" aria-labelledby="section-title-{{ $item['id'] }}" wire:key="section-{{ $item['id'] }}">
                    <h2 id="section-title-{{ $item['id'] }}" class="text-xl font-bold sm:text-2xl">{{ \App\Support\LocalizedCatalogText::name($item) }}</h2>
                    <p class="mt-1 mb-4 text-sm text-zinc-600 dark:text-zinc-400">{{ \App\Support\LocalizedCatalogText::description($item) }}</p>
                    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
                        @foreach (array_slice($visibleProducts, 0, \App\Livewire\Storefront\Catalog::PREVIEW_SIZE) as $product)
                            <li wire:key="product-{{ $product['id'] }}">
                                <x-product-card
                                    :priority="$loop->parent->first && $loop->index < 4"
                                    :name="\App\Support\LocalizedCatalogText::name($product)"
                                    :price="$product['price']"
                                    :image="$product['image_url'] ?? \App\Support\ProductImageUrl::forProduct($product)"
                                    :href="route('catalog.product', $product['id'])" />
                            </li>
                        @endforeach
                    </ul>
                    @if (count($visibleProducts) > \App\Livewire\Storefront\Catalog::PREVIEW_SIZE)
                        <div class="mt-4">
                            <flux:button :href="route('home', ['section' => $item['id']])" icon-trailing="arrow-right" wire:navigate>
                                {{ __('storefront.view_all', ['count' => count($visibleProducts)]) }}
                            </flux:button>
                        </div>
                    @endif
                </section>
            @empty
                <x-empty-state :message="__('storefront.no_sections')" />
            @endforelse
        </div>
    @endif
</div>
