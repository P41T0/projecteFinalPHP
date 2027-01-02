<div>
    <x-admin.tabs />
    <x-page-header :title="__('admin.store_products', ['store' => $store->town])" />

    <div class="mb-4 max-w-md">
        <flux:input type="search" wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            :label="__('storefront.search')" :placeholder="__('storefront.search_placeholder')" />
    </div>

    <form wire:submit="save" class="mx-auto rounded-2xl border border-green-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
        @error('products')
            <p class="mb-3 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
        @enderror

        @if ($page->isEmpty())
            <x-empty-state :message="$search === '' ? __('admin.no_store_products') : __('storefront.no_results')" icon="archive-box" />
        @else
            <ul class="grid gap-x-8 lg:grid-cols-2">
                @foreach ($page as $product)
                    <li wire:key="stock-{{ $product->id }}" class="border-b border-zinc-200 py-2 dark:border-zinc-800">
                        <label class="flex items-center justify-between gap-3">
                            <span class="min-w-0">
                                <span class="sr-only">{{ __('admin.stock_quantity') }}</span>
                                {{ \App\Support\LocalizedCatalogText::name($product) }}
                            </span>
                            <input type="number" name="products[{{ $product->id }}]" wire:model.live.blur="products.{{ $product->id }}"
                                min="0" max="1000000" inputmode="numeric" class="w-28 shrink-0 rounded-lg px-3 py-2 text-right">
                        </label>
                        @error('products.'.$product->id)
                            <p class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                        @enderror
                    </li>
                @endforeach
            </ul>
            <x-pagination :paginator="$page" />
        @endif

        <div class="mt-4">
            <x-admin.form-actions :cancel="route('stores.index')">
                @if ($pending > 0)
                    <p class="text-sm text-amber-800 dark:text-amber-300" role="status">{{ trans_choice('admin.unsaved_changes', $pending) }}</p>
                    <flux:button variant="ghost" wire:click="discard">{{ __('admin.discard') }}</flux:button>
                @endif
            </x-admin.form-actions>
        </div>
    </form>
</div>
