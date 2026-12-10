{{--
    Dialog for choosing an image from the shared media library, or uploading a new one.
    Placed inside an Alpine component that provides the picker state and actions:
    isPickerOpen, closeImagePicker(), isUploading, uploadImage(fileInput), pickerSearch,
    pickerError, libraryImages, filteredLibraryImages and chooseLibraryImage(libraryImage)
    (resources/js/rich-text-editor.js, resources/js/share-image-picker.js).

    headingExpression: Alpine expression for the heading text, for headings that change
    with the component's state; otherwise "heading" is shown.
--}}
@props([
    'heading' => __('Choose an image'),
    'headingExpression' => null,
])

<div
    x-show="isPickerOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    x-on:click.self="closeImagePicker()"
>
    <div class="flex max-h-[85vh] w-full max-w-3xl flex-col gap-4 rounded-xl bg-white p-4 shadow-xl dark:bg-zinc-900" role="dialog" aria-modal="true" aria-label="{{ __('Choose an image') }}">
        <div class="flex items-center justify-between gap-4">
            @if ($headingExpression !== null)
                <flux:heading size="lg" x-text="{{ $headingExpression }}"></flux:heading>
            @else
                <flux:heading size="lg">{{ $heading }}</flux:heading>
            @endif
            <flux:button type="button" size="sm" variant="ghost" icon="x-mark" x-on:click="closeImagePicker()" aria-label="{{ __('Close') }}" />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <label class="cursor-pointer rounded-md border border-dashed border-zinc-400 px-3 py-2 text-sm hover:bg-zinc-50 dark:border-zinc-500 dark:hover:bg-zinc-800">
                <span x-show="! isUploading">{{ __('Upload new image…') }}</span>
                <span x-show="isUploading" x-cloak>{{ __('Uploading…') }}</span>
                <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" x-bind:disabled="isUploading" x-on:change="uploadImage($event.target)" />
            </label>
            <input
                type="search"
                placeholder="{{ __('Search library…') }}"
                class="min-w-40 flex-1 rounded-md border border-zinc-300 bg-white px-2 py-1.5 text-sm dark:border-zinc-600 dark:bg-zinc-900"
                x-model="pickerSearch"
            />
        </div>

        <p x-show="pickerError !== ''" x-cloak x-text="pickerError" class="text-sm text-red-600 dark:text-red-400"></p>

        <div class="min-h-32 overflow-y-auto">
            <p x-show="libraryImages === null" class="text-sm text-zinc-500">{{ __('Loading…') }}</p>
            <p x-show="libraryImages !== null && filteredLibraryImages.length === 0" x-cloak class="text-sm text-zinc-500">{{ __('No images found.') }}</p>

            <ul class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5">
                <template x-for="libraryImage in filteredLibraryImages" x-bind:key="libraryImage.id">
                    <li>
                        <button
                            type="button"
                            class="flex w-full flex-col gap-1 rounded-md p-1 text-start hover:bg-zinc-100 focus:outline-2 focus:outline-blue-500 dark:hover:bg-zinc-800"
                            x-on:click="chooseLibraryImage(libraryImage)"
                        >
                            <img x-bind:src="libraryImage.previewUrl" alt="" loading="lazy" class="aspect-square w-full rounded bg-zinc-100 object-contain dark:bg-zinc-800" />
                            <span class="truncate text-xs" x-text="libraryImage.name"></span>
                        </button>
                    </li>
                </template>
            </ul>
        </div>
    </div>
</div>
