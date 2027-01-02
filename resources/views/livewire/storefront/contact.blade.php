<div class="mx-auto max-w-2xl">
    <x-page-header :title="__('storefront.contact_title')" />

    <form action="{{ route('contact') }}" method="get" class="space-y-4 rounded-2xl border border-green-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
        <flux:input type="email" name="email" :label="__('storefront.contact_email')" :placeholder="__('storefront.contact_email_placeholder')" required />
        <flux:input type="text" name="titol" :label="__('storefront.comment_title')" :placeholder="__('storefront.comment_placeholder')" maxlength="50" required />
        <flux:textarea name="description" :label="__('storefront.comment_description')" :placeholder="__('storefront.comment_placeholder')" maxlength="1000" required />
        <flux:button type="submit" variant="primary" color="green">{{ __('storefront.send_comment') }}</flux:button>
    </form>
</div>
