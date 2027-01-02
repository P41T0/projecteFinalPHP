<div>
    <x-admin.tabs />
    <x-page-header :title="__('admin.manage_stores')">
        <flux:button variant="primary" icon="plus" :href="route('stores.create')" wire:navigate>{{ __('admin.create_store') }}</flux:button>
    </x-page-header>
    <x-admin.flash />

    <form role="search" wire:submit="$refresh" class="mb-4 max-w-md">
        <flux:input type="search" name="q" wire:model.live.debounce.300ms="search" icon="magnifying-glass" :label="__('admin.search_stores')" />
    </form>

    @if ($stores->isEmpty())
        <x-empty-state :message="__('storefront.no_results')" icon="building-storefront" />
    @else
        <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($stores as $store)
                <li wire:key="store-{{ $store->id }}" class="flex flex-col gap-2 rounded-xl border border-green-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                    <h2 class="text-lg font-semibold">{{ $store->town }}</h2>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $store->address }}<br>{{ $store->phone }} · <span class="break-all">{{ $store->email }}</span></p>
                    <div class="mt-auto flex flex-wrap gap-2 pt-2">
                        <flux:button size="sm" variant="primary" icon="archive-box" :href="route('stores.edit', $store)" :aria-label="__('admin.manage_stock_in', ['store' => $store->town])" wire:navigate>
                            {{ __('admin.manage_stock') }}
                        </flux:button>
                        <flux:button size="sm" icon="pencil-square" :href="route('stores.details', $store)" :aria-label="__('admin.edit_store_named', ['store' => $store->town])" wire:navigate>
                            {{ __('admin.edit_store') }}
                        </flux:button>
                    </div>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$stores" />
    @endif
</div>
