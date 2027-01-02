<x-layouts::app>
    <div class="mx-auto my-12 max-w-4xl rounded-2xl border border-green-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
        <h2 class="text-3xl text-center font-extrabold">{{ __('admin.edit_product') }}</h2>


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

        <form action="{{ route('products.update', ['product' => $product->id]) }}" method="post" class="col-lg-6" enctype="multipart/form-data">
            {{ csrf_field() }}
            {{ method_field('PUT') }}
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.product_name') }}:
                    <input class=" w-full rounded-lg" type="text" name="name_ca" value="{{ $product->name_ca }}">
            </label>
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.product_name') }} ({{ __('admin.spanish') }}):
                    <input class=" w-full rounded-lg" type="text" name="name_es" value="{{ $product->name_es }}">
            </label>
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.product_name') }} ({{ __('admin.english') }}):
                    <input class=" w-full rounded-lg" type="text" name="name_en" value="{{ $product->name_en }}">
            </label>
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.product_description') }}:
                    <input class=" w-full rounded-lg" type="text" name="description_ca" value="{{ $product->description_ca }}">
            </label>
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.product_description') }} ({{ __('admin.spanish') }}):
                    <input class=" w-full rounded-lg" type="text" name="description_es" value="{{ $product->description_es }}">
            </label>
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.product_description') }} ({{ __('admin.english') }}):
                    <input class=" w-full rounded-lg" type="text" name="description_en" value="{{ $product->description_en }}">
            </label>
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.image') }}
                    
                    <input type="file" accept="image/png,image/gif,image/jpeg,image/webp" name="image" id="" data-defaultvalue="{{ $product->image ? Storage::disk('public')->url($product->image) : '' }}">
            </label>
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.price') }}
                    <input class=" rounded-lg" type="number" name="price" step="0.01" min="0" id="" value={{$product->price}}>
                    
            </label>

            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.section') }}:
                    <select class="px-4 py-3 w-full rounded-full" name="section_id" aria-describedby="product-visibility-warning">
                        @foreach ($sections as $section)
                        <option value="{{$section->id}}" {{ $section->id == $product->section_id ? 'selected' : '' }}>
                            {{ \App\Support\LocalizedCatalogText::name($section) }}</option>
                        @endforeach
                    </select>

            </label>
            <label class="block py-2">
                <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.show_product') }}:
                    <input type="checkbox" name="is_visible" {{$product->is_visible ? 'checked' : ''}} aria-describedby="product-visibility-warning">
            </label>
            <p id="product-visibility-warning" class="my-2 text-amber-800 dark:text-amber-300">{{ __('admin.hide_product_cart_warning') }}</p>

            <br /><br />
            <x-primary-button class="ml-4 py-2">
                &radic; {{ __('admin.save') }}
            </x-primary-button>
            <a href="{{ route('products.index') }}"
                class="inline-flex items-center px-4 py-2 bg-red-800 border border-transparent rounded-md font-semibold text-xs uppercase tracking-widest hover:bg-red-700 active:bg-red-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150"
                onclick="return confirm(@js(__('admin.confirm_leave')))">
                &cross; {{ __('admin.cancel') }}
            </a>
        </form>
    </div>
</x-layouts::app>
