<?php

namespace App\Http\Controllers;

use App\Actions\Integrations\CreateIntegration;
use App\Models\Account;
use App\Models\Integration;
use App\Passport\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Approve a new connection as one of the account's integrations, or as a new
 * one. Passport does the rest.
 */
class ApproveConnectionController extends Controller
{
    /**
     * What the consent form sends in place of an integration's public ID.
     */
    public const string NEW_INTEGRATION = 'new';

    public function __invoke(
        Request $request,
        ResponseInterface $psrResponse,
        CreateIntegration $createIntegration,
        Connection $connection,
        ApproveAuthorizationController $approve,
    ): Response {
        $account = Account::query()->where('public_id', $request->string('account')->value())->firstOrFail();
        Gate::authorize('manage', $account);

        return DB::transaction(function () use ($request, $psrResponse, $account, $createIntegration, $connection, $approve): Response {
            $integration = $request->input('integration') === self::NEW_INTEGRATION
                ? $createIntegration->handle($account, $request->only('name', 'role'))
                : $this->existing($account, $request->string('integration')->value());

            $connection->integrationId = $integration->id;

            return $approve->approve($request, $psrResponse);
        });
    }

    private function existing(Account $account, string $integrationId): Integration
    {
        return $account->integrations()->where('is_active', true)->where('public_id', $integrationId)->first()
            ?? throw ValidationException::withMessages(['integration' => __('Choose an integration that is switched on, or a new one.')]);
    }
}
