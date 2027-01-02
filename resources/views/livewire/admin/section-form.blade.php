<div>
    <x-admin.tabs />
    <x-page-header :title="$sectionId ? __('admin.edit_section') : __('admin.create_section')" />

    <form wire:submit="save" class="mx-auto max-w-5xl space-y-6 rounded-2xl border border-green-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
        <x-admin.translated-fields prefix="name" max="100" :label="__('admin.section_name')" :placeholder="__('admin.enter_section_name')" />
        <x-admin.translated-fields prefix="description" max="255" :label="__('admin.section_description')" :placeholder="__('admin.enter_section_description')" />

        @if ($sectionId)
            <div>
                <label class="flex min-h-11 items-center gap-3 font-medium">
                    <input type="checkbox" name="is_visible" wire:model="is_visible" class="size-5 accent-green-700" aria-describedby="section-visibility-warning">
                    {{ __('admin.show_section') }}
                </label>
                <p id="section-visibility-warning" class="mt-2 text-sm text-amber-800 dark:text-amber-300">{{ __('admin.hide_section_cart_warning') }}</p>
            </div>
        @else
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('admin.new_section_hidden') }}</p>
        @endif

        <x-admin.form-actions :cancel="route('sections.index')" />
    </form>
</div>
