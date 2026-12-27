<?php

namespace App\Models;

use JamesGifford\Auth\PublicId\Concerns\HasPublicId;
use Laravel\Passkeys\Passkey as BasePasskey;

/**
 * @property string $public_id
 */
class Passkey extends BasePasskey
{
    use HasPublicId;

    public function publicIdPrefix(): string
    {
        return 'passkey';
    }
}
