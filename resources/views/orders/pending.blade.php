<x-layouts::app>
    <div class="m-5 rounded-2xl border border-green-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <h1 class="text-xl font-bold">{{ __('cart.pending_orders') }}</h1>
        <p>{{ __('cart.created_date_help') }}</p>
        @if (session('status'))
            <p class="mt-2 text-green-700 dark:text-green-400" role="status">{{ session('status') }}</p>
        @endif
        @forelse ($orders as $order)
            <article class="my-4 rounded-xl border border-green-200 p-4 dark:border-zinc-700">
                <p>{{ __('cart.order_reference', ['id' => $order->id]) }}</p>
                <p>{{ __('cart.created_date', ['date' => $order->created_at->format('Y-m-d H:i')]) }}</p>
                <p>{{ __('cart.pickup_store', ['store' => $order->store->town]) }}</p>
                <p>{{ __('cart.customer') }}:
                    @if ($order->user)
                        {{ $order->user->name }} ({{ $order->user->email }})
                    @else
                        {{ __('cart.deleted_customer') }}
                    @endif
                </p>
                <ul class="my-2 list-inside list-disc">
                    @foreach ($order->products as $product)
                        <li>{{ $product->{'name_' . app()->getLocale()} }} — {{ $product->pivot->quantity }} × {{ $product->pivot->unit_price }}€</li>
                    @endforeach
                </ul>
                <p>{{ __('cart.order_total', ['total' => $order->confirmedTotal()]) }}</p>
                <form method="POST" action="{{ route('admin.orders.collect', $order) }}">
                    @csrf
                    <button class="mt-3 cursor-pointer rounded bg-green-700 p-2 text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300" type="submit">
                        {{ __('cart.mark_collected') }}
                    </button>
                </form>
            </article>
        @empty
            <p class="mt-4">{{ __('cart.no_pending_orders') }}</p>
        @endforelse
        {{ $orders->links() }}
    </div>
</x-layouts::app>
