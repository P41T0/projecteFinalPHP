<x-layouts::app>
    <div class="mx-auto max-w-xl p-6 text-center">
        <h1 class="text-2xl font-semibold">{{ __('welcome.start') }}</h1>
        <p class="mt-4">{{ __('welcome.suggestion') }}</p>
        <a href="{{ route('inici') }}" class="mt-6 inline-block rounded-md bg-green-700 px-4 py-2 text-white hover:bg-green-800">
            {{ __('storefront.home') }}
        </a>
    </div>
</x-layouts::app>
