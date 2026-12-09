@props([
    'content' => '',
    'label' => null,
    'name' => 'body',
])

@php
    // Field names like "body[en]" are stored as "body.en" in old input and the error bag.
    $inputKey = str_replace(['[', ']'], ['.', ''], $name);

    $libraryUrls = [
        'picker' => route('library-images.picker'),
        'upload' => route('library-images.store'),
    ];
    $alignmentLabels = ['center' => __('Centred'), 'left' => __('Left'), 'right' => __('Right')];
    $sizeLabels = ['small' => __('Small'), 'medium' => __('Medium'), 'large' => __('Large'), 'full' => __('Full width')];
    $toolbarSelectedClass = 'bg-zinc-200 dark:bg-zinc-700';
@endphp

<div {{ $attributes->class('space-y-2') }}>
    @if ($label)
        <flux:label>{{ $label }}</flux:label>
    @endif

    <div
        x-data="tiptapEditor(@js(old($inputKey, $content)), @js($libraryUrls))"
        data-load-error-message="{{ __('The media library could not be loaded.') }}"
        class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
        x-on:keydown.escape="closeImagePicker()"
    >
        <input type="hidden" name="{{ $name }}" x-model="content" />

        <div class="flex flex-wrap gap-1 border-b border-zinc-200 p-2 dark:border-zinc-700">
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleBold')"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('bold') }"
            >
                {{ __('Bold') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleItalic')"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('italic') }"
            >
                {{ __('Italic') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleHeading', { level: 2 })"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('heading', { level: 2 }) }"
            >
                {{ __('H2') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleHeading', { level: 3 })"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('heading', { level: 3 }) }"
            >
                {{ __('H3') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleBulletList')"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('bulletList') }"
            >
                {{ __('List') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleOrderedList')"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('orderedList') }"
            >
                {{ __('Ordered') }}
            </flux:button>
            <flux:button type="button" size="sm" variant="ghost" icon="photo" x-on:click="openImagePicker('insert')">
                {{ __('Image') }}
            </flux:button>
            <flux:button type="button" size="sm" variant="ghost" x-on:click="command('undo')">
                {{ __('Undo') }}
            </flux:button>
            <flux:button type="button" size="sm" variant="ghost" x-on:click="command('redo')">
                {{ __('Redo') }}
            </flux:button>
        </div>

        {{-- Settings of the image selected in the text (click an image to select it). --}}
        <div
            x-show="selectedImage !== null"
            x-cloak
            class="flex flex-wrap items-end gap-x-4 gap-y-2 border-b border-zinc-200 bg-zinc-50 p-2 text-sm dark:border-zinc-700 dark:bg-zinc-800/50"
        >
            <label class="flex min-w-48 flex-1 flex-col gap-1">
                <span class="text-xs font-medium text-zinc-500">{{ __('Alt text (describes the image for screen readers and search engines)') }}</span>
                <input
                    type="text"
                    class="rounded-md border border-zinc-300 bg-white px-2 py-1 dark:border-zinc-600 dark:bg-zinc-900"
                    x-bind:value="selectedImage?.alt ?? ''"
                    x-on:input="setSelectedImageAlt($event.target.value)"
                />
            </label>

            <div class="flex flex-col gap-1">
                <span class="text-xs font-medium text-zinc-500">{{ __('Alignment') }}</span>
                <div class="flex gap-1">
                    @foreach ($alignmentLabels as $alignment => $alignmentLabel)
                        <flux:button
                            type="button"
                            size="sm"
                            variant="ghost"
                            x-on:click="setSelectedImageLayout({ alignment: @js($alignment) })"
                            x-bind:class="selectedImage?.alignment === @js($alignment) && selectedImage?.size !== 'full' && @js($toolbarSelectedClass)"
                            x-bind:disabled="selectedImage?.size === 'full'"
                        >{{ $alignmentLabel }}</flux:button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-1">
                <span class="text-xs font-medium text-zinc-500">{{ __('Size') }}</span>
                <div class="flex gap-1">
                    @foreach ($sizeLabels as $size => $sizeLabel)
                        <flux:button
                            type="button"
                            size="sm"
                            variant="ghost"
                            x-on:click="setSelectedImageLayout({ size: @js($size) })"
                            x-bind:class="selectedImage?.size === @js($size) && @js($toolbarSelectedClass)"
                        >{{ $sizeLabel }}</flux:button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-1">
                <span class="text-xs font-medium text-zinc-500">{{ __('Position in text') }}</span>
                <div class="flex gap-1">
                    <flux:button type="button" size="sm" variant="ghost" icon="arrow-up" x-on:click="moveSelectedImage('up')" x-bind:disabled="! selectedImage?.canMoveUp">{{ __('Move up') }}</flux:button>
                    <flux:button type="button" size="sm" variant="ghost" icon="arrow-down" x-on:click="moveSelectedImage('down')" x-bind:disabled="! selectedImage?.canMoveDown">{{ __('Move down') }}</flux:button>
                </div>
            </div>

            <div class="flex gap-1">
                <flux:button type="button" size="sm" variant="ghost" icon="arrow-path" x-on:click="openImagePicker('replace')">{{ __('Replace') }}</flux:button>
                <flux:button type="button" size="sm" variant="ghost" icon="trash" x-on:click="removeSelectedImage()">{{ __('Remove') }}</flux:button>
            </div>

            <p class="w-full text-xs text-zinc-500">
                {{ __('A left or right aligned image sits beside the content that follows it. To place it next to a list or paragraph, move the image above it.') }}
            </p>
        </div>

        <div x-ref="editor"></div>

        {{-- Image picker: upload a new image or choose one from the shared media library. --}}
        <div
            x-show="isPickerOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            x-on:click.self="closeImagePicker()"
        >
            <div class="flex max-h-[85vh] w-full max-w-3xl flex-col gap-4 rounded-xl bg-white p-4 shadow-xl dark:bg-zinc-900" role="dialog" aria-modal="true" aria-label="{{ __('Choose an image') }}">
                <div class="flex items-center justify-between gap-4">
                    <flux:heading size="lg" x-text="pickerPurpose === 'replace' ? @js(__('Replace image')) : @js(__('Insert image'))"></flux:heading>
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
    </div>

    @error($inputKey)
        <flux:error name="{{ $inputKey }}" />
    @enderror
</div>
