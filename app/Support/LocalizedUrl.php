<?php

namespace App\Support;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Request;

/**
 * URLs for the public site, which exists once per language:
 * the primary language has no prefix (/about), every other language
 * is served below its code (/de/about) with route names prefixed "de.".
 */
final class LocalizedUrl
{
    /**
     * Route names (without language prefix) that are registered once per language.
     *
     * @var list<string>
     */
    public const LOCALIZED_ROUTE_NAMES = ['home', 'pages.show', 'pages.entry'];

    /**
     * Languages that are served below a URL prefix, e.g. ['de'].
     *
     * @return list<string>
     */
    public static function prefixedLocales(): array
    {
        return array_values(array_filter(
            TranslatedInput::supportedLocales(),
            fn (string $locale): bool => $locale !== TranslatedInput::primaryLocale(),
        ));
    }

    public static function routeName(string $routeName, ?string $locale = null): string
    {
        $locale ??= App::getLocale();

        return $locale === TranslatedInput::primaryLocale() ? $routeName : $locale.'.'.$routeName;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function route(string $routeName, array $parameters = [], ?string $locale = null): string
    {
        return route(self::routeName($routeName, $locale), $parameters);
    }

    /**
     * The current public page in the given language, keeping the route parameters and the
     * listed query parameters. Pages outside the localized public site map to that
     * language's home page.
     *
     * @param  list<string>|null  $keptQueryKeys  null keeps the whole query string
     */
    public static function currentPage(string $locale, ?array $keptQueryKeys = null): string
    {
        $currentRoute = Request::route();
        $baseRouteName = self::baseRouteName($currentRoute?->getName());

        if ($currentRoute === null || $baseRouteName === null) {
            return self::route('home', [], $locale);
        }

        $query = Request::query();

        if ($keptQueryKeys !== null) {
            $query = array_intersect_key($query, array_flip($keptQueryKeys));
        }

        return self::route($baseRouteName, [...$currentRoute->parameters(), ...$query], $locale);
    }

    /**
     * "de.pages.show" -> "pages.show"; null for routes that are not localized.
     */
    private static function baseRouteName(?string $routeName): ?string
    {
        if ($routeName === null) {
            return null;
        }

        foreach (self::prefixedLocales() as $locale) {
            if (str_starts_with($routeName, $locale.'.')) {
                $routeName = substr($routeName, strlen($locale) + 1);

                break;
            }
        }

        return in_array($routeName, self::LOCALIZED_ROUTE_NAMES, true) ? $routeName : null;
    }
}
