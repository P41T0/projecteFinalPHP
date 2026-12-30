<flux:dropdown position="bottom" align="end">
    <flux:button variant="ghost" size="sm">
        {{ __('account.language') }} · {{ strtoupper(app()->getLocale()) }}
    </flux:button>

    <flux:menu>
        <flux:menu.item :href="route('localization', ['locale' => 'ca'])">Català</flux:menu.item>
        <flux:menu.item :href="route('localization', ['locale' => 'en'])">English</flux:menu.item>
        <flux:menu.item :href="route('localization', ['locale' => 'es'])">Español</flux:menu.item>
    </flux:menu>
</flux:dropdown>
