<x-layouts::app>
    <div class="border-b border-green-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
    <ul class="flex flex-wrap p-2 text-top-center justify-center">
        <li class="ml-5 mr-5 rounded-md p-1 hover:bg-green-100 dark:hover:bg-zinc-800"><a href="{{route('sections.index')}}">{{ __('admin.manage_sections') }}</a></li>
        <li class="ml-5 mr-5 rounded-md p-1 hover:bg-green-100 dark:hover:bg-zinc-800"><a href="{{route('products.index')}}">{{ __('admin.manage_products') }}</a></li>
    </ul>
</div>
    <h1 class="text-center text-xl font-bold">{{ __('admin.manage_stores') }}</h1>
@foreach ($stores as $store)
    <div class="m-2 rounded-xl border border-green-200 bg-white p-3 hover:bg-green-50 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:bg-zinc-800">
        <a href="{{route('stores.edit', $store->id)}}">
        <p>{{$store->town}}</p>
        <p>{{$store->address}}</p>
        </a>
    </div>
@endforeach
    {{ $stores->links() }}
</x-layouts::app>