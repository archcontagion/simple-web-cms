<?php

namespace App\Support;

use Closure;

/**
 * Turns submitted per-language form values (e.g. title[en], title[de]) into the
 * translations array stored by spatie/laravel-translatable.
 */
class TranslatedInput
{
    /**
     * Keep only supported locales, drop blank values and optionally transform each value.
     *
     * @param  array<string, mixed>|null  $valuesByLocale
     * @param  (Closure(string): string)|null  $transformValue
     * @return array<string, string>
     */
    public static function clean(?array $valuesByLocale, ?Closure $transformValue = null): array
    {
        $translations = [];

        foreach (self::supportedLocales() as $locale) {
            $value = $valuesByLocale[$locale] ?? null;

            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            $translations[$locale] = $transformValue !== null ? $transformValue($value) : $value;
        }

        return $translations;
    }

    /**
     * @return list<string>
     */
    public static function supportedLocales(): array
    {
        /** @var list<string> $supportedLocales */
        $supportedLocales = config('cms.supported_locales', ['en']);

        return $supportedLocales;
    }

    public static function primaryLocale(): string
    {
        /** @var string $primaryLocale */
        $primaryLocale = config('app.fallback_locale', 'en');

        return $primaryLocale;
    }
}
