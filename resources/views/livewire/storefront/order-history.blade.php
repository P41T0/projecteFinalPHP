<div>
    <x-page-header :title="__('cart.history')" :subtitle="__('cart.created_date_help')" />

    @if ($orders->isEmpty())
        <x-empty-state :message="__('cart.no_history')" icon="clock" />
    @else
        <ul class="grid gap-3 md:grid-cols-2">
            @foreach ($orders as $order)
                <li wire:key="order-{{ $order->id }}">
                    <article class="flex h-full flex-col gap-1 rounded-xl border border-green-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-lg font-bold">{{ __('cart.order_total', ['total' => $order->confirmedTotal()]) }}</p>
                            <flux:badge size="sm" :color="$order->collected_at ? 'green' : 'amber'">{{ $order->collected_at ? __('cart.collected') : __('cart.awaiting_collection') }}</flux:badge>
                        </div>
                        <p class="text-sm">{{ __('cart.pickup_store', ['store' => $order->store->town]) }}</p>
                        <p class="text-sm">{{ __('cart.created_date', ['date' => $order->created_at->format('Y-m-d H:i')]) }}</p>
                        <p class="text-xs break-all text-zinc-500 dark:text-zinc-400">{{ __('cart.order_reference', ['id' => $order->id]) }}</p>
                        <div class="mt-auto pt-2">
                            <flux:button size="sm" :href="route('orders.show', $order)" wire:navigate>{{ __('cart.view_order') }}</flux:button>
                        </div>
                    </article>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$orders" />
    @endif
</div>
