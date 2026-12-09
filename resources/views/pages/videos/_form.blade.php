@php
    $titleTranslations = isset($video) ? $video->getTranslations('title') : [];
    $descriptionTranslations = isset($video) ? $video->getTranslations('description') : [];
@endphp

{{-- x-data: Alpine only processes the language fields' x-show inside a component. --}}
<div class="space-y-6" x-data>
    <x-editor-language-switch />

    @if (isset($video))
        {{-- The URL is fixed: the stored thumbnail belongs to this video. --}}
        <div class="flex flex-wrap items-center gap-4">
            <img src="{{ $video->thumbnailUrl() }}" alt="" class="aspect-video w-48 rounded-md object-cover" />
            <div class="min-w-0 space-y-1 text-sm">
                <p class="font-medium">{{ $video->platform->label() }}</p>
                <flux:link :href="$video->url" target="_blank" class="break-all text-sm">{{ $video->url }}</flux:link>
                <p class="text-zinc-500">{{ __('To show a different video, add it as a new one.') }}</p>
            </div>
        </div>
    @else
        <div>
            <flux:input
                name="url"
                type="url"
                :label="__('YouTube or Vimeo link *')"
                :description="__('Title and thumbnail are loaded from the platform and stored on this site, so the video page makes no requests to the platform until a visitor clicks a video.')"
                :value="old('url')"
                placeholder="https://www.youtube.com/watch?v=…"
                autofocus
            />
            @error('url')
                <flux:error name="url" />
            @enderror
        </div>
    @endif

    @if ($groupOptions !== [])
        @php
            $selectedGroupId = (string) old('video_group_id', isset($video) ? $video->video_group_id : ($preselectedGroupId ?? ''));
        @endphp
        <div>
            <flux:select name="video_group_id" :label="__('Group')">
                <flux:select.option value="">{{ __('No group (shown first)') }}</flux:select.option>
                @foreach ($groupOptions as $groupId => $groupTitle)
                    <flux:select.option value="{{ $groupId }}" :selected="$selectedGroupId === (string) $groupId">{{ $groupTitle }}</flux:select.option>
                @endforeach
            </flux:select>
            @error('video_group_id')
                <flux:error name="video_group_id" />
            @enderror
        </div>
    @endif

    <x-translatable-input
        name="title"
        :label="isset($video) ? __('Title') : __('Title (empty: the title from the platform)')"
        :values="$titleTranslations"
        :required="isset($video)"
    />

    @foreach (config('cms.supported_locales') as $locale)
        <div x-show="$store.editorLanguage.isShown(@js($locale))" @unless ($locale === config('app.fallback_locale')) x-cloak @endunless>
            <x-tiptap-editor
                :label="__('Description (optional)').' ('.strtoupper($locale).')'"
                name="description[{{ $locale }}]"
                :content="$descriptionTranslations[$locale] ?? ''"
            />
        </div>
    @endforeach
</div>
