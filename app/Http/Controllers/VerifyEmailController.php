<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifyEmailRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Verify the signed-in user's email address from the emailed link.
     */
    public function __invoke(VerifyEmailRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->intended(route('home', absolute: false).'?verified=1');
    }
}
