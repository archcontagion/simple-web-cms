{{-- x-data: Alpine only processes the language fields' x-show inside a component. --}}
<div class="space-y-6" x-data>
    <x-editor-language-switch />

    <x-translatable-input
        name="title"
        :label="__('Group title')"
        :values="isset($videoGroup) ? $videoGroup->getTranslations('title') : []"
        required
        autofocus
    />

    @foreach (config('cms.supported_locales') as $locale)
        <div x-show="$store.editorLanguage.isShown(@js($locale))" @unless ($locale === config('app.fallback_locale')) x-cloak @endunless>
            <x-tiptap-editor
                :label="__('Description (optional)').' ('.strtoupper($locale).')'"
                name="description[{{ $locale }}]"
                :content="isset($videoGroup) ? ($videoGroup->getTranslations('description')[$locale] ?? '') : ''"
            />
        </div>
    @endforeach

    <flux:text class="text-sm">{{ __('Title and description are shown above the group’s videos. Changes apply immediately.') }}</flux:text>
</div>
