<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the public site cookie-free for ordinary visitors.
 *
 * Public pages need no session: they only read content. The session (and with it the
 * session cookie and a row in the sessions table) is started only when the browser
 * already has a session cookie, i.e. for someone who has visited the login or admin.
 * That keeps the Dashboard link, content previews and the navigation preview working
 * for logged-in users. Used on the public routes instead of StartSession,
 * ShareErrorsFromSession and the CSRF middleware (public routes only answer GET).
 */
class StartSessionForReturningVisitors
{
    public function __construct(
        private readonly StartSession $startSession,
        private readonly ShareErrorsFromSession $shareErrorsFromSession,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->cookies->has((string) config('session.cookie'))) {
            return $next($request);
        }

        return $this->startSession->handle(
            $request,
            fn (Request $sessionRequest): Response => $this->shareErrorsFromSession->handle($sessionRequest, $next),
        );
    }
}
