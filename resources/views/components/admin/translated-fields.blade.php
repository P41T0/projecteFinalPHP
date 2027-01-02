@props(['prefix', 'label', 'placeholder', 'max'])

@php
    $languages = ['ca' => null, 'es' => __('admin.spanish'), 'en' => __('admin.english')];
@endphp

<div class="grid gap-3 md:grid-cols-3">
    @foreach ($languages as $code => $language)
        <flux:input name="{{ $prefix }}_{{ $code }}" wire:model="{{ $prefix }}_{{ $code }}" maxlength="{{ $max }}"
            :label="$language === null ? $label : $label.' ('.$language.')'" :placeholder="$placeholder" />
    @endforeach
</div>
