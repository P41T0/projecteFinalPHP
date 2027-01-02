<div>
    @if ($order)
        <x-page-header :title="__('cart.confirmed_title')" />

        <div class="space-y-4 rounded-2xl border border-green-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:callout variant="success" icon="check-circle"
                :text="__($justConfirmed ? 'cart.closed' : 'cart.already_closed', ['total' => $total, 'store' => $store])" />
            <flux:badge :color="$order->collected_at ? 'green' : 'amber'">{{ $order->collected_at ? __('cart.collected') : __('cart.awaiting_collection') }}</flux:badge>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-zinc-200 dark:border-zinc-700">
                        <tr>
                            <th scope="col" class="py-2 pr-2">{{ __('cart.product_name') }}</th>
                            <th scope="col" class="px-2 py-2 text-right">{{ __('cart.quantity') }}</th>
                            <th scope="col" class="py-2 pl-2 text-right">{{ __('cart.unit_price') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($order->products as $product)
                            <tr>
                                <td class="py-2 pr-2">{{ \App\Support\LocalizedCatalogText::name($product) }}</td>
                                <td class="px-2 py-2 text-right">{{ $product->pivot->quantity }}</td>
                                <td class="py-2 pl-2 text-right"><x-price :value="$product->pivot->unit_price" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-2">{{ __('cart.no_products') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button variant="primary" color="green" :href="route('home')" wire:navigate>{{ __('cart.return_home') }}</flux:button>
                <flux:button variant="ghost" :href="route('orders.history')" wire:navigate>{{ __('cart.history') }}</flux:button>
            </div>
        </div>
    @endif
</div>
