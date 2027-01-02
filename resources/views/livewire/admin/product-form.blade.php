<div>
    <x-admin.tabs />
    <x-page-header :title="$productId ? __('admin.edit_product') : __('admin.create_product')" />

    <form wire:submit="save" class="mx-auto max-w-5xl space-y-6 rounded-2xl border border-green-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
        <x-admin.translated-fields prefix="name" max="100" :label="__('admin.product_name')" :placeholder="__('admin.enter_product_name')" />
        <x-admin.translated-fields prefix="description" max="255" :label="__('admin.product_description')" :placeholder="__('admin.enter_product_description')" />

        <div class="grid gap-3 md:grid-cols-2">
            <flux:input type="number" name="price" wire:model="price" step="0.01" min="0" max="1000000" inputmode="decimal" :label="__('admin.price')" />
            <flux:select name="section_id" wire:model="section_id" :label="__('admin.section')">
                @foreach ($sections as $section)
                    <flux:select.option value="{{ $section->id }}">{{ \App\Support\LocalizedCatalogText::name($section) }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <fieldset>
            <legend class="font-medium">{{ __('admin.images') }}</legend>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('admin.images_help', ['max' => $maxImages]) }}</p>

            @if ($gallery !== [])
                <ul class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-5">
                    @foreach ($gallery as $image)
                        @php($removed = in_array($image->id, $remove_images, true))
                        <li wire:key="image-{{ $image->id }}" @class(['flex flex-col gap-2 rounded-lg border p-2', 'border-red-500 opacity-60' => $removed, 'border-zinc-200 dark:border-zinc-700' => ! $removed]) data-test="gallery-image">
                            <img class="h-32 w-full object-contain" src="{{ \App\Support\ProductImageUrl::forImage($image, 'small') }}"
                                alt="{{ __('admin.image_number', ['number' => $loop->iteration]) }}" loading="lazy" decoding="async">
                            <p class="text-center text-sm">
                                {{ $removed ? __('admin.will_be_removed') : ($loop->first ? __('admin.main_image') : __('admin.image_number', ['number' => $loop->iteration])) }}
                            </p>
                            <div class="mt-auto flex flex-wrap justify-center gap-1">
                                <flux:button size="sm" icon="arrow-left" wire:click="move('{{ $image->id }}', -1)" :disabled="$loop->first" :aria-label="__('admin.move_earlier')" />
                                <flux:button size="sm" icon="star" wire:click="makeMain('{{ $image->id }}')" :disabled="$loop->first" :aria-label="__('admin.make_main')" />
                                <flux:button size="sm" icon="arrow-right" wire:click="move('{{ $image->id }}', 1)" :disabled="$loop->last" :aria-label="__('admin.move_later')" />
                                <flux:button size="sm" :icon="$removed ? 'arrow-uturn-left' : 'trash'" wire:click="toggleRemove('{{ $image->id }}')"
                                    :aria-label="$removed ? __('admin.keep_image') : __('admin.remove_image')" :aria-pressed="$removed ? 'true' : 'false'" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($images !== [])
                <p class="mt-3 text-sm font-medium">{{ __('admin.new_images') }}</p>
                <ul class="mt-2 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-5">
                    @foreach ($images as $index => $upload)
                        <li wire:key="upload-{{ $index }}-{{ $upload->getFilename() }}" class="flex flex-col gap-2 rounded-lg border border-dashed border-green-500 p-2" data-test="new-image">
                            @if (! $errors->has('images.'.$index) && $upload->isPreviewable())
                                <img class="h-32 w-full object-contain" src="{{ $upload->temporaryUrl() }}" alt="{{ $upload->getClientOriginalName() }}">
                            @else
                                <flux:icon name="exclamation-triangle" class="mx-auto my-12 size-8 text-amber-600" />
                            @endif
                            <p class="truncate text-sm">{{ $upload->getClientOriginalName() }}</p>
                            <flux:button size="sm" icon="x-mark" wire:click="removeUpload({{ $index }})">{{ __('admin.remove_image') }}</flux:button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <label class="mt-3 block">
                <span class="mb-1 block text-sm font-medium">{{ __('admin.add_images') }}</span>
                <input type="file" wire:model="images" name="images[]" multiple accept="image/png,image/gif,image/jpeg,image/webp"
                    class="block w-full rounded-lg p-2 file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-green-700 file:px-3 file:py-2 file:font-medium file:text-white dark:file:bg-green-400 dark:file:text-green-950">
            </label>
            <p class="mt-1 text-sm" role="status" wire:loading wire:target="images">{{ __('admin.uploading') }}</p>

            @if ($errors->has('images') || $errors->has('images.*') || $errors->has('remove_images.*') || $errors->has('image_positions.*'))
                <ul class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">
                    @foreach ([...$errors->get('images'), ...collect($errors->get('images.*'))->flatten(), ...collect($errors->get('remove_images.*'))->flatten(), ...collect($errors->get('image_positions.*'))->flatten()] as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </fieldset>

        @if ($productId)
            <div>
                <label class="flex min-h-11 items-center gap-3 font-medium">
                    <input type="checkbox" name="is_visible" wire:model="is_visible" class="size-5 accent-green-700" aria-describedby="product-visibility-warning">
                    {{ __('admin.show_product') }}
                </label>
                <p id="product-visibility-warning" class="mt-2 text-sm text-amber-800 dark:text-amber-300">{{ __('admin.hide_product_cart_warning') }}</p>
            </div>
        @else
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('admin.new_product_hidden') }}</p>
        @endif

        <x-admin.form-actions :cancel="route('products.index')" />
    </form>
</div>
