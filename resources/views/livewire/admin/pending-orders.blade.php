<div>
    <x-admin.tabs />
    <x-page-header :title="__('cart.pending_orders')" :subtitle="__('cart.created_date_help')" />

    @if ($status !== '')
        <flux:callout variant="success" icon="check-circle" class="mb-4" role="status" :heading="$status" />
    @endif

    @if ($orders->isEmpty())
        <x-empty-state :message="__('cart.no_pending_orders')" icon="clipboard-document-check" />
    @else
        <div class="grid gap-3 lg:grid-cols-2">
            @foreach ($orders as $order)
                <article wire:key="order-{{ $order->id }}" class="flex flex-col gap-1 rounded-xl border border-green-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold">{{ $order->store->town }}</h2>
                        <p class="text-lg font-bold">{{ __('cart.order_total', ['total' => $order->confirmedTotal()]) }}</p>
                    </div>
                    <p class="text-sm">{{ __('cart.customer') }}:
                        @if ($order->user)
                            {{ $order->user->name }} (<span class="break-all">{{ $order->user->email }}</span>)
                        @else
                            {{ __('cart.deleted_customer') }}
                        @endif
                    </p>
                    <p class="text-sm">{{ __('cart.created_date', ['date' => $order->created_at->format('Y-m-d H:i')]) }}</p>
                    <p class="text-sm">{{ __('cart.pickup_store', ['store' => $order->store->town]) }}</p>
                    <p class="text-xs break-all text-zinc-500 dark:text-zinc-400">{{ __('cart.order_reference', ['id' => $order->id]) }}</p>
                    <ul class="my-2 list-inside list-disc text-sm">
                        @foreach ($order->products as $product)
                            <li>{{ \App\Support\LocalizedCatalogText::name($product) }} — {{ $product->pivot->quantity }} × {{ $product->pivot->unit_price }}€</li>
                        @endforeach
                    </ul>
                    <div class="mt-auto pt-2">
                        <flux:button variant="primary" icon="check" wire:click="collect('{{ $order->id }}')">{{ __('cart.mark_collected') }}</flux:button>
                    </div>
                </article>
            @endforeach
        </div>
        <x-pagination :paginator="$orders" />
    @endif
</div>
