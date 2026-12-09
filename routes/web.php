<?php

use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\SetLocaleFromUrl;
use App\Http\Middleware\StartSessionForReturningVisitors;
use App\Support\LocalizedUrl;
use App\Support\TranslatedInput;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::middleware(['auth', 'verified'])->group(function () {
    // The dashboard is the header/footer navigation editor.
    Route::get('dashboard', [NavigationController::class, 'edit'])->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/pages.php';

/*
 * Everything public is cookie-free for ordinary visitors: no session cookie, no CSRF
 * cookie, no session row. Only browsers that already have a session (after logging in)
 * get one here too. See App\Http\Middleware\StartSessionForReturningVisitors.
 */
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->middleware(StartSessionForReturningVisitors::class)
    ->group(function () {
        // Generated on request from the published content; registered before the public catch-all routes.
        Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
        Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

        /*
         * The public site, once per language: the primary language without a prefix
         * (/about, /gallery/harbour) and every other language below its code
         * (/de/about, /de/gallery/harbour). Route names get the same prefix ("de.pages.show").
         *
         * Registered last so application routes win. Prefixed languages are registered before
         * the primary language, otherwise "/de/about" would be caught as page "de", entry "about".
         * The first path segment may not be one of the application's own route prefixes.
         */
        $reservedFirstSegments = ['admin', 'dashboard', 'login', 'logout', 'register', 'settings', 'storage', 'user', 'email', 'passkeys', 'up', 'livewire', ...LocalizedUrl::prefixedLocales()];
        $publicPageSlugPattern = '^(?!'.implode('|', array_map(fn (string $segment): string => $segment.'$', $reservedFirstSegments)).')[^/]+';

        $localesInRegistrationOrder = [...LocalizedUrl::prefixedLocales(), TranslatedInput::primaryLocale()];

        foreach ($localesInRegistrationOrder as $locale) {
            $isPrimaryLocale = $locale === TranslatedInput::primaryLocale();

            Route::middleware(SetLocaleFromUrl::class.':'.$locale)
                ->prefix($isPrimaryLocale ? '' : $locale)
                ->name($isPrimaryLocale ? '' : $locale.'.')
                ->group(function () use ($publicPageSlugPattern) {
                    Route::get('/', [PageController::class, 'home'])->name('home');

                    // Gallery artworks and blog posts live one level below their page.
                    Route::get('/{pageSlug}/{entrySlug}', [PageController::class, 'showEntry'])
                        ->where('pageSlug', $publicPageSlugPattern)
                        ->where('entrySlug', '[^/]+')
                        ->name('pages.entry');

                    Route::get('/{slug}', [PageController::class, 'show'])
                        ->where('slug', $publicPageSlugPattern)
                        ->name('pages.show');
                });
        }
    });
