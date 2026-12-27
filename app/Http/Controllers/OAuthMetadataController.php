<?php

namespace App\Http\Controllers;

use App\Providers\AppServiceProvider;
use Illuminate\Http\JsonResponse;

/**
 * How an app finds out where to connect: protected resource metadata (RFC
 * 9728) and authorization server metadata (RFC 8414). These take the place of
 * laravel/mcp's own routes, which offer ways to authenticate that Projectile
 * does not, and keep their names, which its WWW-Authenticate header uses.
 */
class OAuthMetadataController extends Controller
{
    public function protectedResource(?string $path = null): JsonResponse
    {
        return response()->json([
            'resource' => url('/'.ltrim((string) $path, '/')),
            'authorization_servers' => [url('/')],
            'scopes_supported' => [AppServiceProvider::CONNECTION_SCOPE],
            'bearer_methods_supported' => ['header'],
        ]);
    }

    public function authorizationServer(): JsonResponse
    {
        return response()->json([
            'issuer' => url('/'),
            'authorization_endpoint' => route('passport.authorizations.authorize'),
            'token_endpoint' => route('passport.token'),
            'registration_endpoint' => route('mcp.oauth.register'),
            'response_types_supported' => ['code'],
            'code_challenge_methods_supported' => ['S256'],
            'scopes_supported' => [AppServiceProvider::CONNECTION_SCOPE],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_methods_supported' => ['none'],
        ]);
    }
}
