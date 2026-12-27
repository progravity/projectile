<?php

use App\Mcp\Servers\ProjectileServer;
use App\Models\Integration;
use App\Models\User;
use App\Support\CurrentAuthor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Server\Testing\TestResponse as McpResponse;
use Laravel\Mcp\Server\Tool;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Someone with an account of their own.
 */
function owner(): User
{
    return User::factory()->withAccount()->create();
}

/**
 * A description with every heading a new account asks for.
 */
const READY_DESCRIPTION = "## Context\n\nWhy\n\n## What should happen\n\nThis\n\n## Constraints\n\nNone\n\n## Done when\n\nIt does\n\n## How to check\n\nLook";

/**
 * Call a tool the way a connection of this integration does.
 *
 * @param  class-string<Tool>  $tool
 * @param  array<string, mixed>  $arguments
 */
function callTool(Integration $integration, string $tool, array $arguments = []): McpResponse
{
    return app(CurrentAuthor::class)->actAs($integration, fn () => ProjectileServer::tool($tool, $arguments));
}

/**
 * The JSON a tool replies with.
 *
 * @param  class-string<Tool>  $tool
 * @param  array<string, mixed>  $arguments
 * @return array<string, mixed>
 */
function readTool(Integration $integration, string $tool, array $arguments = []): array
{
    $response = callTool($integration, $tool, $arguments)->assertOk();

    return json_decode((fn () => $this->content()[0])->call($response), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * The code verifier the test Claude keeps to itself until it asks for tokens.
 */
const PKCE_VERIFIER = 'claude-test-code-verifier-0123456789-abcdefghijklmnop';

/**
 * Claude as it registers itself: a public client with Claude's own callback.
 */
function registerClaude(): Client
{
    return app(ClientRepository::class)->createAuthorizationCodeGrantClient(
        'Claude', ['https://claude.ai/api/mcp/auth_callback'], confidential: false,
    );
}

/**
 * The query Claude opens the consent screen with.
 *
 * @return array<string, string>
 */
function authorizationQuery(Client $client): array
{
    return [
        'client_id' => (string) $client->getKey(),
        'redirect_uri' => $client->redirect_uris[0],
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'claude-state',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', PKCE_VERIFIER, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
    ];
}

/**
 * Open the consent screen as a user, then approve it with these choices.
 *
 * @param  array<string, mixed>  $choices
 */
function approveClaude(User $user, Client $client, array $choices): TestResponse
{
    $query = authorizationQuery($client);
    test()->actingAs($user)->get(route('passport.authorizations.authorize', $query))->assertOk();

    return test()->post(route('connections.approve'), [
        'state' => $query['state'],
        'client_id' => $query['client_id'],
        'auth_token' => session('authToken'),
        'account' => $user->currentAccount->public_id,
        ...$choices,
    ]);
}

/**
 * Connect Claude from start to finish, leaving nobody signed in.
 *
 * @param  array<string, mixed>  $choices
 * @return array{access_token: string, refresh_token: string}
 */
function connectClaude(User $user, array $choices, ?Client $client = null): array
{
    $client ??= registerClaude();
    $location = (string) approveClaude($user, $client, $choices)->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $callback);

    $tokens = test()->post(route('passport.token'), [
        'grant_type' => 'authorization_code',
        'client_id' => (string) $client->getKey(),
        'redirect_uri' => $client->redirect_uris[0],
        'code_verifier' => PKCE_VERIFIER,
        'code' => $callback['code'],
    ])->assertOk()->json();

    test()->flushSession();
    auth()->guard('web')->forgetUser();

    return $tokens;
}

/**
 * Send one request to the tools' address, as each arrives in production: with
 * no user remembered from the one before.
 *
 * @param  array<string, mixed>  $params
 */
function callMcp(?string $accessToken, string $method = 'tools/list', array $params = []): TestResponse
{
    auth()->guard('api')->forgetUser();

    $response = test()->postJson('/mcp', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params,
    ], array_filter([
        'Accept' => 'application/json, text/event-stream',
        'Authorization' => $accessToken === null ? null : "Bearer {$accessToken}",
    ]));
    auth()->shouldUse('web');

    return $response;
}
