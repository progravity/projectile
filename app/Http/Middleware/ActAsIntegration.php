<?php

namespace App\Http\Middleware;

use App\Models\Integration;
use App\Models\User;
use App\Support\CurrentAuthor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handle a request to the tools as the integration its connection belongs to.
 * An integration that is switched off is refused, as is a connection made by
 * someone who no longer manages the account.
 */
class ActAsIntegration
{
    /**
     * How long, in seconds, before an integration's last use is stamped again.
     */
    private const int STAMP_EVERY = 300;

    public function __construct(private CurrentAuthor $author) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $integration = $user instanceof User ? $this->integration($user) : null;

        if ($integration?->account === null) {
            return $this->refuse('This connection belongs to no integration. Remove it and connect again.');
        }

        if (Gate::forUser($user)->denies('manage', $integration->account)) {
            return $this->refuse('Whoever made this connection no longer manages the account. An administrator must connect again.');
        }

        if (! $integration->is_active) {
            return $this->refuse('This integration is switched off. Switch it on in Projectile, under Settings, Integrations.');
        }

        $this->stamp($integration);

        return $this->author->actAs($integration, fn (): Response => $next($request));
    }

    private function integration(User $user): ?Integration
    {
        $token = $user->token();

        if (! $token instanceof AccessToken) {
            return null;
        }

        return Integration::query()
            ->whereKey(Passport::token()->newQuery()->whereKey($token->oauth_access_token_id)->value('integration_id'))
            ->first();
    }

    private function stamp(Integration $integration): void
    {
        Integration::query()->whereKey($integration->id)
            ->where(fn ($query) => $query->whereNull('last_used_at')
                ->orWhere('last_used_at', '<=', now()->subSeconds(self::STAMP_EVERY)))
            ->toBase()->update(['last_used_at' => now()]);
    }

    private function refuse(string $message): Response
    {
        return response()->json(['error' => 'access_denied', 'error_description' => $message], 403);
    }
}
