<?php

namespace App\Actions\Integrations;

use App\Models\Integration;

class SwitchIntegration
{
    /**
     * Switch an integration on or off. Its connections are kept while it is
     * off, but are refused until it is on again.
     */
    public function handle(Integration $integration, bool $on): Integration
    {
        $integration->update(['is_active' => $on]);

        return $integration;
    }
}
