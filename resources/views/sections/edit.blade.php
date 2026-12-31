<x-layouts::app>
    <div class="mx-auto my-12 max-w-4xl rounded-2xl border border-green-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
        <h2 class="text-3xl text-center font-extrabold">{{ __('admin.edit_section') }}</h2>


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
    <form action="{{ route('sections.update', ['section' => $section->id]) }}" method="post" class="col-lg-6">
        {{ csrf_field() }}
        {{ method_field('PUT') }}
        <label class="block py-2">
            <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.section_name') }}:
                <input class=" w-full rounded-lg" type="text" name="name_ca" value="{{ $section->name_ca }}">
        </label>
        <label class="block py-2">
            <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.section_name') }} ({{ __('admin.spanish') }}):
                <input class=" w-full rounded-lg" type="text" name="name_es" value="{{ $section->name_es }}">
        </label>
        <label class="block py-2">
            <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.section_name') }} ({{ __('admin.english') }}):
                <input class=" w-full rounded-lg" type="text" name="name_en" value="{{ $section->name_en}}">
        </label>
        <label class="block py-2">
            <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.section_description') }}:
                <input class=" w-full rounded-lg" type="text" name="description_ca" value="{{ $section->description_ca}}">
        </label>
        <label class="block py-2">
            <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.section_description') }} ({{ __('admin.spanish') }}):
                <input class=" w-full rounded-lg" type="text" name="description_es" value="{{ $section->description_es}}">
        </label>
        <label class="block py-2">
            <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.section_description') }} ({{ __('admin.english') }}):
                <input class=" w-full rounded-lg" type="text" name="description_en" value="{{ $section->description_en}}">
        </label>
    </label>
    <label class="block py-2">
        <span class="text-gray-700 dark:text-zinc-200">{{ __('admin.show_section') }}:
            <input type="checkbox" name="is_visible" {{$section->is_visible ? 'checked' : ''}} aria-describedby="section-visibility-warning">
    </label>
    <p id="section-visibility-warning" class="my-2 text-amber-800 dark:text-amber-300">{{ __('admin.hide_section_cart_warning') }}</p>



        <br /><br />
        <x-primary-button class="ml-4 py-2">
            &radic; {{ __('admin.save') }}
        </x-primary-button>
        <a href="{{ route('sections.index') }}"
            class="inline-flex items-center px-4 py-2 bg-red-800 border border-transparent rounded-md font-semibold text-xs uppercase tracking-widest hover:bg-red-700 active:bg-red-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150"
            onclick="return confirm(@js(__('admin.confirm_leave')))">
            &cross; {{ __('admin.cancel') }}
        </a>
    </form>
    </div>
</x-layouts::app>