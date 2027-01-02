<div x-data="toasts" x-on:toast.window="add" aria-live="polite"
    class="pointer-events-none fixed inset-x-0 bottom-20 z-50 flex flex-col items-center gap-2 px-4 lg:bottom-6 lg:items-end lg:px-6">
    <template x-for="toast in items" :key="toast.id">
        <div class="pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-lg bg-zinc-900 px-4 py-3 text-sm text-white shadow-lg dark:bg-zinc-100 dark:text-zinc-900" data-test="toast">
            <span class="flex-1" x-text="toast.message"></span>
            <a x-show="toast.href" :href="toast.href" x-text="toast.linkLabel" class="font-semibold underline" wire:navigate></a>
            <button type="button" x-on:click="dismiss(toast.id)" aria-label="{{ __('storefront.close') }}" class="p-1">&times;</button>
        </div>
    </template>
</div>
