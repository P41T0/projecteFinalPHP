<?php

use Livewire\Component;

new class extends Component {
    //
}; ?>

<section class="w-full">
    <flux:heading class="sr-only">{{ __('account.appearance_settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('account.appearance')" :subheading="__('account.update_appearance')">
        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
            <flux:radio value="light" icon="sun">{{ __('account.light') }}</flux:radio>
            <flux:radio value="dark" icon="moon">{{ __('account.dark') }}</flux:radio>
            <flux:radio value="system" icon="computer-desktop">{{ __('account.system') }}</flux:radio>
        </flux:radio.group>
    </x-pages::settings.layout>
</section>
