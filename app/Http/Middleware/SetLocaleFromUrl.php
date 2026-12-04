<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the content language from the URL the page was requested under.
 * Each language group in routes/web.php passes its locale, e.g. SetLocaleFromUrl::class.':de'.
 * The language never depends on the session or browser, so every URL always shows the
 * same content (which search engines require to index each language).
 */
class SetLocaleFromUrl
{
    public function handle(Request $request, Closure $next, string $locale): Response
    {
        App::setLocale($locale);

        return $next($request);
    }
}
