<?php

namespace App\Support;

/**
 * First URL path segments that belong to the application, so no public page may use them
 * as its slug. The public site serves pages at /{slug} through catch-all routes
 * (routes/web.php); those routes skip these segments, and page validation rejects them as
 * slugs (App\Concerns\PageValidationRules).
 *
 * When adding a new top-level route, add its first path segment here.
 * Tests\Feature\Pages\ReservedPathSegmentsTest fails for routes that are missing.
 */
final class ReservedPathSegments
{
    /**
     * @var list<string>
     */
    private const APPLICATION_ROUTE_SEGMENTS = [
        'admin',
        'dashboard',
        'email',
        'flux',
        'forgot-password',
        'livewire',
        'login',
        'logout',
        'passkeys',
        'register',
        'reset-password',
        'settings',
        'storage',
        'two-factor-challenge',
        'up',
        'user',
    ];

    /**
     * The application's route segments plus the language codes, which are URL prefixes (/de/...).
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return [...self::APPLICATION_ROUTE_SEGMENTS, ...LocalizedUrl::prefixedLocales()];
    }
}
