<?php

namespace App\Passport;

use Laravel\Passport\Bridge\AccessTokenRepository as PassportAccessTokenRepository;
use Laravel\Passport\Passport;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;

/**
 * Keeps the connection's integration with each access token it is given.
 */
class AccessTokenRepository extends PassportAccessTokenRepository
{
    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        parent::persistNewAccessToken($accessTokenEntity);

        Passport::token()->newQuery()->whereKey($accessTokenEntity->getIdentifier())
            ->update(['integration_id' => app(Connection::class)->integrationId]);
    }
}
