<?php

namespace App\Passport;

use Laravel\Passport\Bridge\AuthCodeRepository as PassportAuthCodeRepository;
use Laravel\Passport\Passport;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;

/**
 * Keeps the chosen integration with an authorization code. There is no code,
 * and so no connection, without one.
 */
class AuthCodeRepository extends PassportAuthCodeRepository
{
    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        $integrationId = app(Connection::class)->integrationId
            ?? throw OAuthServerException::accessDenied('No integration was chosen.');

        parent::persistNewAuthCode($authCodeEntity);

        Passport::authCode()->newQuery()->whereKey($authCodeEntity->getIdentifier())
            ->update(['integration_id' => $integrationId]);
    }

    public function isAuthCodeRevoked(string $codeId): bool
    {
        app(Connection::class)->ofAuthCode($codeId);

        return parent::isAuthCodeRevoked($codeId);
    }
}
