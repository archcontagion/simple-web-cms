@php
    use App\Enums\PageStatus;
    use App\Http\Requests\SaveArtworkRequest;
    use App\Models\Artwork;

    $primaryLocale = config('app.fallback_locale');
    $titleTranslations = isset($artwork) ? $artwork->getTranslations('title') : [];
    $descriptionTranslations = isset($artwork) ? $artwork->getTranslations('description') : [];
    $titleValue = old('title.'.$primaryLocale, $titleTranslations[$primaryLocale] ?? '');
    $slugValue = old('slug', $artwork->slug ?? '');
    $statusValue = old('status', isset($artwork) ? $artwork->status->value : PageStatus::Draft->value);
    $maximumUploadMegabytes = SaveArtworkRequest::MAXIMUM_IMAGE_KILOBYTES / 1024;
@endphp

<div class="space-y-6" x-data="slugFromTitle(@js($titleValue), @js($slugValue), @js(isset($artwork)))">
    <div class="grid gap-6 sm:grid-cols-[1fr_auto]">
        <div>
            <flux:input
                type="file"
                name="image"
                accept="image/jpeg,image/png,image/webp"
                :label="__('Image')"
                :description="isset($artwork)
                    ? __('Leave empty to keep the current image. JPEG, PNG or WebP, up to :size MB.', ['size' => $maximumUploadMegabytes])
                    : __('JPEG, PNG or WebP, up to :size MB. Thumbnails and responsive sizes are generated automatically.', ['size' => $maximumUploadMegabytes])"
                :required="! isset($artwork)"
            />
            @error('image')
                <flux:error name="image" />
            @enderror
        </div>

        @if (isset($artwork) && $artwork->image())
            <img
                src="{{ $artwork->imageUrl(Artwork::THUMBNAIL_CONVERSION) }}"
                alt="{{ __('Current image') }}"
                class="max-h-40 rounded-md object-contain"
            />
        @endif
    </div>

    <x-translatable-input
        name="title"
        :label="__('Title')"
        :values="$titleTranslations"
        required
        x-model="title"
        x-on:input="onTitleInput"
    />

    <div>
        <flux:input name="slug" :label="__('Slug')" type="text" required x-model="slug" x-on:input="onSlugInput" />
        @error('slug')
            <flux:error name="slug" />
        @enderror
    </div>

    @foreach (config('cms.supported_locales') as $locale)
        <x-tiptap-editor
            :label="__('Description').' ('.strtoupper($locale).')'"
            name="description[{{ $locale }}]"
            :content="$descriptionTranslations[$locale] ?? ''"
        />
    @endforeach

    <div class="grid gap-6 sm:grid-cols-3">
        <div>
            <flux:select name="category_id" :label="__('Category')">
                <flux:select.option value="">{{ __('None') }}</flux:select.option>
                @foreach ($categoryOptions as $categoryId => $categoryName)
                    <flux:select.option
                        value="{{ $categoryId }}"
                        :selected="(string) old('category_id', $artwork->category_id ?? '') === (string) $categoryId"
                    >{{ $categoryName }}</flux:select.option>
                @endforeach
            </flux:select>
            @error('category_id')
                <flux:error name="category_id" />
            @enderror
        </div>

        <div>
            <flux:select name="artwork_medium_id" :label="__('Medium')">
                <flux:select.option value="">{{ __('None') }}</flux:select.option>
                @foreach ($mediumOptions as $mediumId => $mediumName)
                    <flux:select.option
                        value="{{ $mediumId }}"
                        :selected="(string) old('artwork_medium_id', $artwork->artwork_medium_id ?? '') === (string) $mediumId"
                    >{{ $mediumName }}</flux:select.option>
                @endforeach
            </flux:select>
            @error('artwork_medium_id')
                <flux:error name="artwork_medium_id" />
            @enderror
        </div>

        <div>
            <flux:input
                type="date"
                name="created_on"
                :label="__('Created on')"
                :value="old('created_on', isset($artwork) ? $artwork->created_on?->toDateString() : '')"
            />
            @error('created_on')
                <flux:error name="created_on" />
            @enderror
        </div>
    </div>

    @if ($categoryOptions === [] || $mediumOptions === [])
        <flux:text class="text-sm">
            {{ __('Categories and media for the gallery filters are managed under') }}
            <flux:link :href="route('categories.index')">{{ __('Categories') }}</flux:link> /
            <flux:link :href="route('artwork-mediums.index')">{{ __('Media') }}</flux:link>.
        </flux:text>
    @endif

    <div class="space-y-2" x-data="{ status: @js($statusValue) }">
        <flux:label>{{ __('Status') }}</flux:label>
        <flux:radio.group name="status" variant="segmented" x-model="status">
            <flux:radio value="draft">{{ __('Draft') }}</flux:radio>
            <flux:radio value="published">{{ __('Published') }}</flux:radio>
        </flux:radio.group>
        @error('status')
            <flux:error name="status" />
        @enderror
    </div>
</div>
