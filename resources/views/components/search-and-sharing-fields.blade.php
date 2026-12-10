{{--
    Collapsible "Search & sharing" section of the page and post forms: optional overrides
    for search results and link previews, and the noindex option
    (App\Models\Concerns\HasSearchAndSharingSettings). Empty fields fall back to the
    automatic values. Opens by itself when something is set or has an error.

    content: the page or post being edited (with its unpublished changes), or null when creating.
--}}
@props([
    'content' => null,
])

@php
    use App\Models\LibraryImage;

    $seoTitleTranslations = $content?->getTranslations('seo_title') ?? [];
    $metaDescriptionTranslations = $content?->getTranslations('meta_description') ?? [];
    $noindexValue = (bool) old('noindex', $content?->noindex ?? false);

    $shareImageId = old('share_image_id', $content?->share_image_id);
    $shareImage = filled($shareImageId) ? LibraryImage::query()->with('media')->find($shareImageId) : null;
    $initialShareImage = $shareImage !== null
        ? ['id' => $shareImage->id, 'name' => $shareImage->name, 'previewUrl' => $shareImage->editorAttributes()['previewUrl']]
        : null;

    $libraryUrls = [
        'picker' => route('library-images.picker'),
        'upload' => route('library-images.store'),
    ];

    $fieldNames = ['seo_title', 'meta_description', 'share_image_id', 'noindex'];
    $hasErrors = collect($fieldNames)->contains(fn (string $fieldName): bool => $errors->has($fieldName) || $errors->has($fieldName.'.*'));
    $isOpen = $hasErrors
        || array_filter((array) old('seo_title', $seoTitleTranslations)) !== []
        || array_filter((array) old('meta_description', $metaDescriptionTranslations)) !== []
        || $initialShareImage !== null
        || $noindexValue;
@endphp

<details @if ($isOpen) open @endif class="group rounded-lg border border-zinc-200 dark:border-zinc-700">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-3">
        <span>
            <span class="font-medium">{{ __('Search & sharing') }}</span>
            <span class="block text-sm text-zinc-500">{{ __('Optional. How this appears in search results and link previews.') }}</span>
        </span>
        <flux:icon.chevron-down class="size-5 shrink-0 text-zinc-500 transition group-open:rotate-180" />
    </summary>

    <div class="space-y-6 border-t border-zinc-200 px-4 py-4 dark:border-zinc-700">
        <div class="space-y-1">
            <x-translatable-input name="seo_title" :label="__('SEO title')" :values="$seoTitleTranslations" />
            <flux:text class="text-sm">{{ __('Shown in search results and link previews. Empty: the title. Search engines show about 60 characters.') }}</flux:text>
        </div>

        <div class="space-y-1">
            @foreach (config('cms.supported_locales') as $locale)
                @php($inputKey = 'meta_description.'.$locale)
                <div x-show="$store.editorLanguage.isShown(@js($locale))" @unless ($locale === config('app.fallback_locale')) x-cloak @endunless>
                    <flux:textarea
                        name="meta_description[{{ $locale }}]"
                        :label="__('Meta description').' ('.strtoupper($locale).')'"
                        rows="3"
                    >{{ old($inputKey, $metaDescriptionTranslations[$locale] ?? '') }}</flux:textarea>
                    @error($inputKey)
                        <flux:error :name="$inputKey" />
                    @enderror
                </div>
            @endforeach
            <flux:text class="text-sm">{{ __('Summary for search results and link previews. Empty: the beginning of the text. Search engines show about 155 characters.') }}</flux:text>
        </div>

        <div
            class="space-y-2"
            x-data="shareImagePicker(@js($initialShareImage), @js($libraryUrls))"
            data-load-error-message="{{ __('The media library could not be loaded.') }}"
            x-on:keydown.escape="closeImagePicker()"
        >
            <flux:label>{{ __('Share image') }}</flux:label>
            <input type="hidden" name="share_image_id" x-bind:value="selectedImage?.id ?? ''" value="{{ $initialShareImage['id'] ?? '' }}" />

            <div class="flex items-center gap-4">
                <template x-if="selectedImage !== null">
                    <img x-bind:src="selectedImage.previewUrl" x-bind:alt="selectedImage.name" class="size-20 rounded bg-zinc-100 object-contain dark:bg-zinc-800" />
                </template>
                <div class="flex flex-wrap items-center gap-2">
                    <span x-show="selectedImage !== null" x-text="selectedImage?.name" class="text-sm"></span>
                    <flux:button type="button" size="sm" icon="photo" x-on:click="openImagePicker()">
                        <span x-text="selectedImage === null ? @js(__('Choose image…')) : @js(__('Change…'))">{{ __('Choose image…') }}</span>
                    </flux:button>
                    <flux:button type="button" size="sm" variant="ghost" x-show="selectedImage !== null" x-on:click="removeImage()">{{ __('Remove') }}</flux:button>
                </div>
            </div>

            <flux:text class="text-sm">{{ __('Shown when the page is shared on social media or in messengers; ideally landscape, 1200 × 630 pixels. Empty: an image from the content, or the site’s default image.') }}</flux:text>

            @error('share_image_id')
                <flux:error name="share_image_id" />
            @enderror

            <x-library-image-picker-dialog :heading="__('Choose share image')" />
        </div>

        {{-- A native checkbox with a hidden fallback, like the start page option, so the unchecked state is submitted. --}}
        <div class="space-y-1">
            <input type="hidden" name="noindex" value="0" />
            <label class="flex items-start gap-3 text-sm">
                <input
                    type="checkbox"
                    name="noindex"
                    value="1"
                    class="mt-0.5 size-4 rounded border-zinc-300 dark:border-zinc-600"
                    @checked($noindexValue)
                />
                <span>
                    <span class="font-medium">{{ __('Hide from search engines') }}</span>
                    <span class="block text-zinc-500">{{ __('Asks search engines not to list this page and leaves it out of the sitemap. Visitors can still open it. Useful for e.g. an imprint or a thank-you page.') }}</span>
                </span>
            </label>
            @error('noindex')
                <flux:error name="noindex" />
            @enderror
        </div>
    </div>
</details>
