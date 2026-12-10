@php
    $primaryLocale = config('app.fallback_locale');
    $titleTranslations = isset($post) ? $post->getTranslations('title') : [];
    $bodyTranslations = isset($post) ? $post->getTranslations('body') : [];
    $titleValue = old('title.'.$primaryLocale, $titleTranslations[$primaryLocale] ?? '');
    $slugValue = old('slug', $post->slug ?? '');
@endphp

<div class="space-y-6" x-data="slugFromTitle(@js($titleValue), @js($slugValue), @js(isset($post)))">
    <x-editor-language-switch />

    <x-translatable-input
        name="title"
        :label="__('Title')"
        :values="$titleTranslations"
        required
        autofocus
        x-model="title"
        x-on:input="onTitleInput"
    />

    <div>
        <flux:input name="slug" :label="__('Slug')" type="text" required x-model="slug" x-on:input="onSlugInput" />
        @error('slug')
            <flux:error name="slug" />
        @enderror
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <flux:input
                type="datetime-local"
                name="published_at"
                :label="__('Publication date')"
                :description="__('Optional, e.g. when the poem was written. Empty: the moment it is published.')"
                :value="old('published_at', isset($post) ? $post->published_at?->format('Y-m-d\TH:i') : '')"
            />
            @error('published_at')
                <flux:error name="published_at" />
            @enderror
        </div>
    </div>

    @foreach (config('cms.supported_locales') as $locale)
        <div x-show="$store.editorLanguage.isShown(@js($locale))" @unless ($locale === config('app.fallback_locale')) x-cloak @endunless>
            <x-tiptap-editor
                :label="__('Text').' ('.strtoupper($locale).')'"
                name="body[{{ $locale }}]"
                :content="$bodyTranslations[$locale] ?? ''"
            />
        </div>
    @endforeach

    <x-search-and-sharing-fields :content="$post ?? null" />
</div>
