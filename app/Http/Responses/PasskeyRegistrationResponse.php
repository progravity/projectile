<?php

namespace App\Http\Responses;

use App\Models\Passkey;
use Illuminate\Http\JsonResponse;
use Laravel\Passkeys\Http\Responses\PasskeyRegistrationResponse as BaseResponse;

/**
 * The reply when a passkey is added, with its public ID, not the integer key.
 */
class PasskeyRegistrationResponse extends BaseResponse
{
    public function toResponse($request)
    {
        $response = parent::toResponse($request);

        if ($response instanceof JsonResponse && $this->passkey instanceof Passkey) {
            $response->setData([...$response->getData(true), 'id' => $this->passkey->public_id]);
        }

        return $response;
    }
}
