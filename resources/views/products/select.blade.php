<x-layouts::app>
    <div class="border-b border-green-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
    <ul class="flex flex-wrap p-2 text-top-center justify-center">
        <li class="ml-5 mr-5 rounded-md p-1 hover:bg-green-100 dark:hover:bg-zinc-800"><a href="{{route('seccions.index')}}">{{ __('admin.manage_sections') }}</a></li>
        <li class="ml-5 mr-5 rounded-md p-1 hover:bg-green-100 dark:hover:bg-zinc-800"><a href="{{route('botigues.index')}}">{{ __('admin.manage_stores') }}</a></li>
    </ul>
</div>
    <h1 class="text-center text-xl font-bold">{{ __('admin.manage_products') }}</h1>
@foreach ($productes as $producte)
    <div class="m-2 rounded-xl border border-green-200 bg-white p-3 hover:bg-green-50 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:bg-zinc-800">
        <a href="{{route('productes.edit', $producte->id)}} ">
        <p>{{$producte->name_ca}} {{ $producte->is_visible ? __('admin.visible') : __('admin.hidden') }}</p>
        <p>{{$producte->description_ca}}</p>
        </a>
    </div>
@endforeach
<a href="{{route('productes.create')}}"><h1 class="m-2 rounded-xl bg-green-700 p-3 text-center font-medium text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300">{{ __('admin.create_product') }}</h1></a>
</x-layouts::app>