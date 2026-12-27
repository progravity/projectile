<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Passport\Exceptions\OAuthServerException;
use League\OAuth2\Server\Exception\OAuthServerException as LeagueOAuthServerException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Require PKCE with the S256 method on every authorization request, as
 * OAuth 2.1 does. Passport's authorization server (league/oauth2-server)
 * also accepts the `plain` method, which is the default when no method is
 * named, and lets confidential clients skip the challenge altogether.
 *
 * Runs on Passport's routes (passport.middleware) but checks only the
 * authorization request itself; approving or denying continues a request
 * that already passed here. A refusal is the same OAuth error response
 * Passport gives for its own PKCE errors: 400, `invalid_request`, and no
 * redirect.
 */
class RequireS256CodeChallenge
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('passport.authorizations.authorize')) {
            return $next($request);
        }

        $challenge = $request->query('code_challenge');

        if (! is_string($challenge) || $challenge === '') {
            throw new OAuthServerException(LeagueOAuthServerException::invalidRequest(
                'code_challenge',
                'Code challenge must be provided.',
            ));
        }

        if ($request->query('code_challenge_method') !== 'S256') {
            throw new OAuthServerException(LeagueOAuthServerException::invalidRequest(
                'code_challenge_method',
                'Code challenge method must be `S256`.',
            ));
        }

        return $next($request);
    }
}
