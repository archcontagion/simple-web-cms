@php
    $primaryLocale = config('app.fallback_locale');
    $nameTranslations = isset($filterOption) ? $filterOption->getTranslations('name') : [];
    $nameValue = old('name.'.$primaryLocale, $nameTranslations[$primaryLocale] ?? '');
    $slugValue = old('slug', $filterOption->slug ?? '');
@endphp

<div class="space-y-6" x-data="slugFromTitle(@js($nameValue), @js($slugValue), @js(isset($filterOption)))">
    <x-editor-language-switch />

    <x-translatable-input
        name="name"
        :label="__('Name')"
        :values="$nameTranslations"
        required
        autofocus
        x-model="title"
        x-on:input="onTitleInput"
    />

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <flux:input
                name="slug"
                :label="__('Slug')"
                :description="__('Used in filtered gallery links, e.g. ?category=portraits')"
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
            <flux:input
                name="sort_order"
                :label="__('Order')"
                :description="__('Lower numbers are listed first.')"
                type="number"
                min="0"
                :value="old('sort_order', $filterOption->sort_order ?? 0)"
            />
            @error('sort_order')
                <flux:error name="sort_order" />
            @enderror
        </div>
    </div>
</div>
