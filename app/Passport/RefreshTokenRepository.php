<?php

namespace App\Passport;

use Laravel\Passport\Bridge\RefreshTokenRepository as PassportRefreshTokenRepository;

/**
 * Finds the integration again when a connection renews its access token.
 */
class RefreshTokenRepository extends PassportRefreshTokenRepository
{
    public function isRefreshTokenRevoked(string $tokenId): bool
    {
        app(Connection::class)->ofRefreshToken($tokenId);

        return parent::isRefreshTokenRevoked($tokenId);
    }
}
