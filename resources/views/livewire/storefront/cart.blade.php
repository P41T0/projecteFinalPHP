<div>
    <x-page-header :title="__('cart.title')" />

    @error('stock')
        <flux:callout variant="danger" icon="exclamation-triangle" :text="$message" class="mb-4" role="alert" />
    @enderror
    @error('products')
        <flux:callout variant="danger" icon="exclamation-triangle" :text="$message" class="mb-4" role="alert" />
    @enderror
    @error('storeId')
        <flux:callout variant="danger" icon="exclamation-triangle" :text="$message" class="mb-4" role="alert" />
    @enderror

    @if ($productCount === 0)
        <x-empty-state :message="__('cart.empty')" icon="shopping-cart">
            <flux:button variant="primary" color="green" :href="route('home')" wire:navigate>{{ __('cart.return_home') }}</flux:button>
        </x-empty-state>
    @else
        <p class="mb-1">{{ trans_choice('cart.product_count', $productCount) }}</p>
        <p class="mb-4 text-sm text-zinc-600 dark:text-zinc-400">{{ __('cart.quantity_help') }}</p>

        <form wire:submit="save" class="grid gap-6 lg:grid-cols-[1fr_20rem] lg:items-start">
            <ul class="space-y-3">
                @foreach ($order->products as $product)
                    @php($name = \App\Support\LocalizedCatalogText::name($product))
                    <li class="flex gap-3 rounded-xl border border-green-200 bg-white p-3 shadow-sm dark:border-zinc-800 dark:bg-zinc-900" wire:key="line-{{ $product->id }}" data-test="cart-line">
                        <a href="{{ route('catalog.product', $product->id) }}" class="shrink-0" wire:navigate>
                            <img src="{{ \App\Support\ProductImageUrl::forProduct($product, 'small') }}" alt="" width="80" height="80" loading="lazy" class="size-20 rounded-lg object-cover">
                        </a>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="font-semibold">{{ $name }}</h2>
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="remove('{{ $product->id }}')"
                                    :aria-label="__('cart.remove_product', ['product' => $name])" />
                            </div>
                            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('cart.unit_price') }}: <x-price :value="$product->price" /></p>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1">
                                    <flux:button size="sm" icon="minus" wire:click="decrement('{{ $product->id }}')"
                                        :disabled="$product->pivot->quantity <= 1" :aria-label="__('cart.decrease', ['product' => $name])" />
                                    <input type="number" min="0" max="{{ $maxQuantity }}" inputmode="numeric"
                                        wire:model.live.blur="quantities.{{ $product->id }}"
                                        aria-label="{{ __('cart.quantity_of', ['product' => $name]) }}"
                                        class="h-8 w-16 rounded-lg border border-zinc-300 bg-white text-center dark:border-zinc-700 dark:bg-zinc-800">
                                    <flux:button size="sm" icon="plus" wire:click="increment('{{ $product->id }}')"
                                        :disabled="$product->pivot->quantity >= $maxQuantity" :aria-label="__('cart.increase', ['product' => $name])" />
                                </div>
                                <p class="font-bold" data-test="line-total"><x-price :value="bcmul($product->price, (string) $product->pivot->quantity, 2)" /></p>
                            </div>
                            @error('quantities.'.$product->id)
                                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </li>
                @endforeach
            </ul>

            <aside class="space-y-4 rounded-xl border border-green-200 bg-white p-4 shadow-sm lg:sticky lg:top-4 dark:border-zinc-800 dark:bg-zinc-900">
                <flux:select wire:model.live="storeId" name="store_id" :label="__('cart.select_store')">
                    @foreach ($stores as $store)
                        <flux:select.option value="{{ $store->id }}">{{ $store->town }}</flux:select.option>
                    @endforeach
                </flux:select>
                <p class="text-lg font-bold" aria-live="polite">{{ __('cart.total') }} <x-price :value="$total" /></p>
                <flux:modal.trigger name="confirm-order">
                    <flux:button variant="primary" color="green" class="w-full">{{ __('cart.confirm_order') }}</flux:button>
                </flux:modal.trigger>
                <flux:button variant="ghost" :href="route('home')" class="w-full" wire:navigate>{{ __('cart.continue_shopping') }}</flux:button>
            </aside>
        </form>

        <flux:modal name="confirm-order" class="max-w-md">
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('cart.confirm_order') }}</flux:heading>
                <flux:text>{{ __('cart.confirm_prompt') }}</flux:text>
                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('cart.cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button variant="primary" color="green" wire:click="confirm" data-test="confirm-order-button">{{ __('cart.confirm_yes') }}</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
