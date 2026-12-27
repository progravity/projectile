<?php

namespace App\Passport;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;

/**
 * The integration of the connection being made or renewed in this request.
 * Passport knows nothing of integrations, so this carries one from the consent
 * screen to the authorization code, from the code to the access token, and
 * from each access token to the next.
 */
#[Scoped]
class Connection
{
    public ?int $integrationId = null;

    public function ofAuthCode(string $codeId): void
    {
        $this->remember(DB::table('oauth_auth_codes')->where('id', $codeId)->value('integration_id'));
    }

    public function ofRefreshToken(string $tokenId): void
    {
        $this->remember(DB::table('oauth_access_tokens')
            ->where('id', DB::table('oauth_refresh_tokens')->where('id', $tokenId)->select('access_token_id'))
            ->value('integration_id'));
    }

    private function remember(mixed $integrationId): void
    {
        $this->integrationId = is_numeric($integrationId) ? (int) $integrationId : null;
    }
}
