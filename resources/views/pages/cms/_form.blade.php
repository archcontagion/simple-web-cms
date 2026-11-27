@php
    use App\Enums\PageStatus;

    $titleValue = old('title', $page->title ?? '');
    $slugValue = old('slug', $page->slug ?? '');
    $bodyValue = old('body', $page->body ?? '');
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
    <div>
        <flux:input
            name="title"
            :label="__('Title')"
            type="text"
            required
            autofocus
            x-model="title"
            x-on:input="onTitleInput"
        />
        @error('title')
            <flux:error name="title" />
        @enderror
    </div>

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

    <input type="hidden" name="is_root" x-bind:value="isRoot ? '1' : '0'" />

    <div x-show="showRootCheckbox" x-cloak>
        <flux:checkbox
            :label="__('Use as site root (served at /)')"
            :description="__('Only one page can be the root. This replaces the previous root page.')"
            x-model="isRoot"
            x-on:change="onIsRootChange"
        />
        @error('is_root')
            <flux:error name="is_root" />
        @enderror
    </div>

    <x-tiptap-editor :content="$bodyValue" :label="__('Body')" />
</div>
