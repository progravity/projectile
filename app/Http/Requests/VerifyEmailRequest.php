<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

/**
 * Matches the link's id against the user's public ID, where the framework's
 * request expects the integer key.
 */
class VerifyEmailRequest extends EmailVerificationRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && hash_equals($user->public_id, (string) $this->route('id'))
            && hash_equals(sha1($user->getEmailForVerification()), (string) $this->route('hash'));
    }
}
