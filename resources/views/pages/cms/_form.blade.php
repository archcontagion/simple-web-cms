@php
    use App\Enums\PageStatus;
    use App\Enums\PageType;

    $primaryLocale = config('app.fallback_locale');
    $titleTranslations = isset($page) ? $page->getTranslations('title') : [];
    $bodyTranslations = isset($page) ? $page->getTranslations('body') : [];
    $titleValue = old('title.'.$primaryLocale, $titleTranslations[$primaryLocale] ?? '');
    $slugValue = old('slug', $page->slug ?? '');
    $typeValue = old('type', isset($page) ? $page->type->value : PageType::Standard->value);
    $typeIsLocked = isset($page) && $page->hasEntries();
    $statusValue = old('status', isset($page) ? $page->status->value : PageStatus::Draft->value);
    $isRootValue = (bool) old('is_root', isset($page) ? $page->is_root : false);
    $parentIdValue = old('parent_id', $parentId ?? (isset($page) ? $page->parent_id : null));
    $slugManuallyEdited = isset($page);
@endphp

<div
    class="space-y-6"
    x-data="{
        title: @js($titleValue),
        slug: @js($slugValue),
        type: @js($typeValue),
        status: @js($statusValue),
        isRoot: @js($isRootValue),
        parentId: @js($parentIdValue !== null && $parentIdValue !== '' ? (string) $parentIdValue : ''),
        slugManuallyEdited: @js($slugManuallyEdited),
        slugify(value) {
            return value
                .toString()
                .normalize('NFKD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9-]+/g, '-')
                .replace(/^-+|-+$/g, '')
                .replace(/-+/g, '-');
        },
        onTitleInput() {
            if (! this.slugManuallyEdited) {
                this.slug = this.slugify(this.title);
            }
        },
        onSlugInput() {
            this.slugManuallyEdited = true;
        },
        onStatusChange() {
            if (this.status === 'draft') {
                this.isRoot = false;
            }
        },
        onIsRootChange() {
            if (this.isRoot) {
                this.parentId = '';
            }
        },
        onParentChange() {
            if (this.parentId !== '') {
                this.isRoot = false;
            }
        },
        get showRootCheckbox() {
            return this.status === 'published' && this.parentId === '';
        },
    }"
>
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
        <flux:input
            name="slug"
            :label="__('Slug')"
            type="text"
            required
            x-model="slug"
            x-on:input="onSlugInput"
        />
        @error('slug')
            <flux:error name="slug" />
        @enderror
    </div>

    <div>
        @if ($typeIsLocked)
            <flux:label>{{ __('Page type') }}</flux:label>
            <input type="hidden" name="type" value="{{ $typeValue }}" />
            <flux:text class="mt-2">
                {{ PageType::from($typeValue)->label() }}
                — {{ __('The type cannot be changed while the page has artworks or posts.') }}
            </flux:text>
        @else
            <flux:select name="type" :label="__('Page type')" x-model="type">
                @foreach (PageType::cases() as $pageType)
                    <flux:select.option value="{{ $pageType->value }}">{{ $pageType->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        @endif
        @error('type')
            <flux:error name="type" />
        @enderror
    </div>

    <div>
        <flux:select
            name="parent_id"
            :label="__('Parent page')"
            placeholder="{{ __('None (top level)') }}"
            x-model="parentId"
            x-on:change="onParentChange"
        >
            <flux:select.option value="">{{ __('None (top level)') }}</flux:select.option>
            @foreach ($parentOptions as $optionId => $optionLabel)
                <flux:select.option value="{{ $optionId }}">{{ $optionLabel }}</flux:select.option>
            @endforeach
        </flux:select>
        @error('parent_id')
            <flux:error name="parent_id" />
        @enderror
    </div>

    <div class="space-y-2">
        <flux:label>{{ __('Status') }}</flux:label>
        <flux:radio.group name="status" variant="segmented" x-model="status" x-on:change="onStatusChange">
            <flux:radio value="draft">{{ __('Draft') }}</flux:radio>
            <flux:radio value="published">{{ __('Published') }}</flux:radio>
        </flux:radio.group>
        @error('status')
            <flux:error name="status" />
        @enderror
    </div>

    {{-- Start page option. A native checkbox submits on its own, so it does not depend on
         Alpine syncing a Flux component; the unchecked state is sent by the hidden input. --}}
    <div class="space-y-1">
        <input type="hidden" name="is_root" value="0" />

        <label x-show="showRootCheckbox" class="flex items-start gap-3 text-sm">
            <input
                type="checkbox"
                name="is_root"
                value="1"
                class="mt-0.5 size-4 rounded border-zinc-300 dark:border-zinc-600"
                x-model="isRoot"
                x-on:change="onIsRootChange"
                @checked($isRootValue)
            />
            <span>
                <span class="font-medium">{{ __('Use as start page (served at /)') }}</span>
                <span class="block text-zinc-500">{{ __('Only one page can be the start page. This replaces the current start page.') }}</span>
            </span>
        </label>

        <flux:text x-show="! showRootCheckbox" class="text-sm">
            {{ __('Published top-level pages can be used as the start page.') }}
        </flux:text>

        @error('is_root')
            <flux:error name="is_root" />
        @enderror
    </div>

    {{-- Gallery and blog pages use the body as an optional introduction above their entries. --}}
    @foreach (config('cms.supported_locales') as $locale)
        <div>
            <flux:label x-text="type === 'standard' ? @js(__('Body').' ('.strtoupper($locale).')') : @js(__('Introduction').' ('.strtoupper($locale).')')">
                {{ __('Body') }} ({{ strtoupper($locale) }})
            </flux:label>
            <x-tiptap-editor
                class="mt-2"
                name="body[{{ $locale }}]"
                :content="$bodyTranslations[$locale] ?? ''"
            />
        </div>
    @endforeach
</div>
