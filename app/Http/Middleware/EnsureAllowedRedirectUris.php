<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse to register an app unless every address it could be sent back to is
 * one config/projectile.php allows.
 *
 * laravel/mcp has its own check, mcp.redirect_domains, but it accepts any path
 * under an allowed origin. It still runs afterward, as a second layer.
 */
class EnsureAllowedRedirectUris
{
    private const string LOCAL_CALLBACK = '#\Ahttp://(localhost|127\.0\.0\.1):[0-9]{1,5}/callback\z#';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $redirectUris = $request->input('redirect_uris');

        if (is_array($redirectUris)) {
            foreach ($redirectUris as $redirectUri) {
                if (! is_string($redirectUri) || ! $this->allows($redirectUri)) {
                    return response()->json([
                        'error' => 'invalid_redirect_uri',
                        'error_description' => 'This redirect URI is not permitted.',
                    ], 400);
                }
            }
        }

        return $next($request);
    }

    private function allows(string $redirectUri): bool
    {
        return in_array($redirectUri, (array) config('projectile.mcp.allowed_redirect_uris'), true)
            || (config('projectile.mcp.allow_local_callback') && preg_match(self::LOCAL_CALLBACK, $redirectUri) === 1);
    }
}
