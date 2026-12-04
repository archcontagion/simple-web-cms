{{--
    One input per supported language, submitted as name[en], name[de], ...
    Only the primary language is required. Extra attributes (e.g. x-model) are put on
    the primary-language input only, so it can drive things like slug generation.
--}}
@props([
    'name',
    'label',
    'values' => [],
    'required' => false,
])

@php
    $primaryLocale = config('app.fallback_locale');
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    @foreach (config('cms.supported_locales') as $locale)
        @php
            $inputKey = $name.'.'.$locale;
            $isPrimaryLocale = $locale === $primaryLocale;
            $localeLabel = $label.' ('.strtoupper($locale).')';
            $currentValue = old($inputKey, $values[$locale] ?? '');
        @endphp

        <div>
            <flux:input
                name="{{ $name }}[{{ $locale }}]"
                :label="$localeLabel"
                type="text"
                :value="$currentValue"
                :required="$required && $isPrimaryLocale"
                {{ $attributes->filter(fn () => $isPrimaryLocale) }}
            />

            @error($inputKey)
                <flux:error :name="$inputKey" />
            @enderror
        </div>
    @endforeach
</div>
