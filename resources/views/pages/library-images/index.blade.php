<x-layouts::app :title="__('Media library')">
    <section class="w-full space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Media library') }}</flux:heading>
                <flux:subheading>{{ __('Images you can insert into pages, posts and artwork descriptions with the editor’s “Image” button.') }}</flux:subheading>
            </div>

            <form method="POST" action="{{ route('library-images.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2">
                @csrf
                <flux:input type="file" name="image" accept="image/jpeg,image/png,image/webp" :label="__('Upload image')" required />
                <flux:button variant="primary" type="submit" class="cursor-pointer">{{ __('Upload') }}</flux:button>
            </form>
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">{{ session('status') }}</flux:callout>
        @endif

        @if ($errors->any())
            <flux:callout variant="danger" icon="exclamation-triangle">
                @foreach ($errors->all() as $errorMessage)
                    <p>{{ $errorMessage }}</p>
                @endforeach
            </flux:callout>
        @endif

        @if ($libraryImages->isEmpty())
            <flux:text>{{ __('No images yet. Upload one here or with the “Image” button in any rich-text editor.') }}</flux:text>
        @else
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($libraryImages as $libraryImage)
                    @php
                        $usages = $usagesByImageId[$libraryImage->id] ?? [];
                    @endphp
                    <li class="flex flex-col gap-2 rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                        <img
                            src="{{ $libraryImage->editorAttributes()['previewUrl'] }}"
                            alt=""
                            loading="lazy"
                            class="aspect-square w-full rounded bg-zinc-100 object-contain dark:bg-zinc-800"
                        />
                        <span class="truncate text-sm font-medium" title="{{ $libraryImage->name }}">{{ $libraryImage->name }}</span>

                        @if ($usages === [])
                            <span class="text-xs text-zinc-500">{{ __('Not used') }}</span>
                        @else
                            <details class="text-xs text-zinc-500">
                                <summary class="cursor-pointer">{{ trans_choice('Used in :count place|Used in :count places', count($usages), ['count' => count($usages)]) }}</summary>
                                <ul class="mt-1 space-y-0.5">
                                    @foreach ($usages as $usage)
                                        <li><flux:link :href="$usage['editUrl']" class="text-xs">{{ $usage['title'] }}</flux:link></li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('library-images.destroy', $libraryImage) }}"
                            class="mt-auto"
                            x-data
                            x-on:submit="if (! confirm(@js(__('Delete “:name”?', ['name' => $libraryImage->name])))) $event.preventDefault()"
                        >
                            @csrf
                            @method('DELETE')
                            <flux:button
                                size="sm"
                                variant="danger"
                                type="submit"
                                class="w-full"
                                :disabled="$usages !== []"
                                :title="$usages !== [] ? __('Remove it from the places it is used first.') : null"
                            >
                                {{ __('Delete') }}
                            </flux:button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts::app>
