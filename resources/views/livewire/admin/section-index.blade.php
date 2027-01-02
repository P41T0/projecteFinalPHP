<div>
    <x-admin.tabs />
    <x-page-header :title="__('admin.manage_sections')">
        <flux:button variant="primary" icon="plus" :href="route('sections.create')" wire:navigate>{{ __('admin.create_section') }}</flux:button>
    </x-page-header>
    <x-admin.flash />

    @if ($sections->isEmpty())
        <x-empty-state :message="__('storefront.no_results')" icon="rectangle-stack" />
    @else
        <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($sections as $section)
                <li wire:key="section-{{ $section->id }}">
                    <a href="{{ route('sections.edit', $section) }}" wire:navigate
                        class="block h-full rounded-xl border border-green-200 bg-white p-4 shadow-sm hover:border-green-500 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-green-400">
                        <span class="block font-semibold">{{ \App\Support\LocalizedCatalogText::name($section) }}</span>
                        <span class="block text-sm text-zinc-600 dark:text-zinc-400">{{ trans_choice('admin.product_count', $section->products_count) }}</span>
                        <span @class(['block text-sm', 'text-green-700 dark:text-green-400' => $section->is_visible, 'text-amber-800 dark:text-amber-300' => ! $section->is_visible])>
                            {{ $section->is_visible ? __('admin.visible') : __('admin.hidden') }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$sections" />
    @endif
</div>
