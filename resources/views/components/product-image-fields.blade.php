@props(['images' => collect()])

<fieldset class="py-2">
    <legend class="text-gray-700 dark:text-zinc-200">{{ __('admin.images') }}</legend>
    <p class="text-sm text-zinc-600 dark:text-zinc-400">
        {{ __('admin.images_help', ['max' => \App\Actions\Products\ProductImageManager::MAX_PER_PRODUCT]) }}
    </p>

    @if ($images->isNotEmpty())
        <ul class="my-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($images as $image)
                <li class="rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                    <img class="h-28 w-full object-contain" src="{{ \App\Support\ProductImageUrl::forImage($image, 'small') }}"
                        alt="{{ __('admin.image_number', ['number' => $loop->iteration]) }}" loading="lazy" decoding="async">
                    <label class="mt-2 flex items-center gap-2 text-sm">
                        {{ __('admin.image_position') }}
                        <input class="w-20 rounded-lg" type="number" min="1" max="99"
                            name="image_positions[{{ $image->id }}]" value="{{ old('image_positions.'.$image->id, $loop->iteration) }}">
                    </label>
                    <label class="mt-1 flex items-center gap-2 text-sm">
                        <input type="checkbox" name="remove_images[]" value="{{ $image->id }}"
                            @checked(in_array($image->id, (array) old('remove_images', []), true))>
                        {{ __('admin.remove_image') }}
                    </label>
                </li>
            @endforeach
        </ul>
    @endif

    <label class="block">
        <span class="sr-only">{{ __('admin.add_images') }}</span>
        <input type="file" accept="image/png,image/gif,image/jpeg,image/webp" name="images[]" multiple>
    </label>
</fieldset>
