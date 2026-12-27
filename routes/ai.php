<?php

use App\Http\Controllers\ApproveConnectionController;
use App\Http\Controllers\OAuthMetadataController;
use App\Http\Middleware\ActAsIntegration;
use App\Http\Middleware\EnsureAllowedRedirectUris;
use App\Mcp\Servers\ProjectileServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;

// The tools. A request without a valid token gets a 401 whose
// WWW-Authenticate header points at the metadata below.
Mcp::web('/mcp', ProjectileServer::class)
    ->middleware(['auth:api', 'throttle:mcp', ActAsIntegration::class]);

// Discovery, and apps registering themselves, before a connection is made.
Route::get('/.well-known/oauth-protected-resource', [OAuthMetadataController::class, 'protectedResource'])
    ->name('mcp.oauth.protected-resource');
Route::get('/.well-known/oauth-protected-resource/{path}', [OAuthMetadataController::class, 'protectedResource'])
    ->where('path', '.*')
    ->name('mcp.oauth.protected-resource.nested');
Route::get('/.well-known/oauth-authorization-server', [OAuthMetadataController::class, 'authorizationServer'])
    ->name('mcp.oauth.authorization-server');
Route::get('/.well-known/oauth-authorization-server/{path}', [OAuthMetadataController::class, 'authorizationServer'])
    ->where('path', '.*')
    ->name('mcp.oauth.authorization-server.nested');

Route::post('/oauth/register', OAuthRegisterController::class)
    ->middleware(['throttle:oauth-register', EnsureAllowedRedirectUris::class])
    ->name('mcp.oauth.register');

// The consent screen's form, in place of Passport's own approval.
Route::post('/oauth/connect', ApproveConnectionController::class)
    ->middleware(['web', 'auth'])
    ->name('connections.approve');
