<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Show the consent screen for every new connection. Passport skips it for an
 * app the user has approved before, but that screen is where the integration
 * is chosen.
 */
class AskForConsent
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('passport.authorizations.authorize')) {
            $prompt = $request->query('prompt');

            $request->merge(['prompt' => is_string($prompt) && str_contains($prompt, 'login') ? 'login consent' : 'consent']);
        }

        return $next($request);
    }
}
