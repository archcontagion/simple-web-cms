{{--
    One input per supported language, submitted as name[en], name[de], ...
    Only the input of the language chosen in the form's language switch is shown
    (resources/views/components/editor-language-switch.blade.php); the others are
    hidden but still submitted. With "required", the server requires the primary language
    (no HTML required attribute: the browser cannot point at a hidden field). Extra attributes
    (e.g. x-model) are put on the primary-language input only, so it can drive things
    like slug generation.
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

<div>
    @foreach (config('cms.supported_locales') as $locale)
        @php
            $inputKey = $name.'.'.$locale;
            $isPrimaryLocale = $locale === $primaryLocale;
            $localeLabel = $label.' ('.strtoupper($locale).')'.($required && $isPrimaryLocale ? ' *' : '');
            $currentValue = old($inputKey, $values[$locale] ?? '');
        @endphp

        <div x-show="$store.editorLanguage.isShown(@js($locale))" @unless ($isPrimaryLocale) x-cloak @endunless>
            <flux:input
                name="{{ $name }}[{{ $locale }}]"
                :label="$localeLabel"
                type="text"
                :value="$currentValue"
                {{ $attributes->filter(fn () => $isPrimaryLocale) }}
            />

            @error($inputKey)
                <flux:error :name="$inputKey" />
            @enderror
        </div>
    @endforeach
</div>
