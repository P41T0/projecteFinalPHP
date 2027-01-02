<x-layouts::app>
    <div class="mx-auto my-12 max-w-4xl rounded-2xl border border-green-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
        <h2 class="text-3xl text-center font-extrabold">{{ __('admin.store_products', ['store' => $store->town]) }}</h2>


        @if (Session::has('message'))
            <div class="border-slate-200" onclick="this.style.display='none'">{{ Session::get('message') }}</div>
        @endif
        @if ($errors->any() > 0)
            <div class="text-red">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('stores.update', ['store' => $store->id]) }}" method="post" class="col-lg-6">
            {{ csrf_field() }}
            {{ method_field('PUT') }}
            @forelse ($store->products as $product)
            <label class="block py-2">
                <caption>{{ __('admin.stock_quantity') }} </caption>
              <span class="text-gray-700 dark:text-zinc-200">{{ \App\Support\LocalizedCatalogText::name($product) }}
                    <input class="rounded-lg" type="number" name="products[{{$product->id}}]" min="0" value="{{$product->pivot->quantity}}" id="">
              </span>
            </label>
            @empty
             <span>{{ __('admin.no_store_products') }}</span>
          @endforelse

            


            <br /><br />
            <x-primary-button class="ml-4 py-2">
                &radic; {{ __('admin.save') }}
            </x-primary-button>
            <a href="{{ route('stores.index') }}"
                class="inline-flex items-center px-4 py-2 bg-red-800 border border-transparent rounded-md font-semibold text-xs uppercase tracking-widest hover:bg-red-700 active:bg-red-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150"
                onclick="return confirm(@js(__('admin.confirm_leave')))">
                &cross; {{ __('admin.cancel') }}
            </a>
        </form>
    </div>
</x-layouts::app>
