<div>
    <x-admin.tabs />
    <x-page-header :title="$storeId ? __('admin.edit_store') : __('admin.create_store')" />

    <form wire:submit="save" class="mx-auto max-w-3xl space-y-4 rounded-2xl border border-green-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
        <flux:input name="town" wire:model="town" maxlength="100" :label="__('admin.town')" />
        <flux:input name="address" wire:model="address" maxlength="255" autocomplete="street-address" :label="__('admin.address')" />
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input type="email" name="email" wire:model="email" maxlength="255" :label="__('admin.store_email')" />
            <flux:input type="tel" name="phone" wire:model="phone" maxlength="30" :label="__('admin.phone')" />
        </div>
        @unless ($storeId)
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('admin.new_store_stock') }}</p>
        @endunless

        <x-admin.form-actions :cancel="route('stores.index')" />
    </form>
</div>
