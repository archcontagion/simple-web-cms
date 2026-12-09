{{--
    Chooses which language the form shows (store: resources/js/editor-language.js).
    Fields of the other languages are only hidden, so they are still saved. A dot marks
    languages with validation errors; the form opens in the first such language.
--}}
@php
    use App\Support\TranslatedInput;

    $supportedLocales = TranslatedInput::supportedLocales();
    $primaryLocale = TranslatedInput::primaryLocale();

    // Error keys of translatable fields end in their locale, e.g. "title.de" or "body.en".
    $localesWithErrors = array_values(array_filter(
        $supportedLocales,
        fn (string $locale): bool => collect($errors->keys())->contains(fn (string $errorKey): bool => str_ends_with($errorKey, '.'.$locale)),
    ));
    $initialLocale = $localesWithErrors[0] ?? $primaryLocale;
@endphp

<div
    x-data
    x-init="$store.editorLanguage.select(@js($initialLocale))"
    class="sticky top-0 z-10 -mx-1 flex items-center gap-3 bg-white/90 px-1 py-2 backdrop-blur dark:bg-zinc-800/90"
>
    <span class="text-sm font-medium text-zinc-500">{{ __('Editing language') }}</span>

    <div class="inline-flex rounded-lg border border-zinc-200 p-0.5 dark:border-zinc-600" role="group" aria-label="{{ __('Editing language') }}">
        @foreach ($supportedLocales as $locale)
            <button
                type="button"
                class="relative cursor-pointer rounded-md px-3 py-1 text-sm font-medium uppercase"
                x-bind:class="$store.editorLanguage.activeLocale === @js($locale) ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-700'"
                x-bind:aria-pressed="$store.editorLanguage.activeLocale === @js($locale)"
                x-on:click="$store.editorLanguage.select(@js($locale))"
            >
                {{ $locale }}
                @if (in_array($locale, $localesWithErrors, true))
                    <span class="absolute -end-0.5 -top-0.5 size-2 rounded-full bg-red-500" title="{{ __('This language has errors') }}"></span>
                @endif
            </button>
        @endforeach
    </div>

    @if ($primaryLocale !== null)
        <span class="hidden text-xs text-zinc-500 sm:inline">{{ __('Empty fields fall back to :language.', ['language' => strtoupper($primaryLocale)]) }}</span>
    @endif
</div>
