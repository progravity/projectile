<?php

namespace App\Actions\Projects;

use App\Models\Domain;

class RemoveDomain
{
    /**
     * Remove a domain from its project. Its issues stay, with no domain.
     */
    public function handle(Domain $domain): void
    {
        $domain->delete();
    }
}
