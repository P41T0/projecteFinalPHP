<x-layouts::app>
    <div class="m-5 rounded-2xl border border-green-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <h1 class="text-xl font-bold">{{ __('cart.history') }}</h1>
        <p>{{ __('cart.created_date_help') }}</p>
        @forelse ($orders as $order)
            <article class="my-4 rounded-xl border border-green-200 p-4 dark:border-zinc-700">
                <p>{{ __('cart.order_reference', ['id' => $order->id]) }}</p>
                <p>{{ __('cart.created_date', ['date' => $order->created_at->format('Y-m-d H:i')]) }}</p>
                <p>{{ __('cart.pickup_store', ['store' => $order->store->town]) }}</p>
                <p>{{ $order->collected_at ? __('cart.collected') : __('cart.awaiting_collection') }}</p>
                <p>{{ __('cart.order_total', ['total' => $order->confirmedTotal()]) }}</p>
                <a class="text-green-700 underline dark:text-green-400" href="{{ route('orders.show', $order) }}">
                    {{ __('cart.view_order') }}
                </a>
            </article>
        @empty
            <p class="mt-4">{{ __('cart.no_history') }}</p>
        @endforelse
        {{ $orders->links() }}
    </div>
</x-layouts::app>
