<?php

namespace App\Actions\Projects;

use App\Models\Domain;
use App\Models\Issue;
use Illuminate\Support\Facades\DB;

class RemoveDomain
{
    /**
     * Remove a domain from its project. Its issues stay, with no domain.
     */
    public function handle(Domain $domain): void
    {
        DB::transaction(function () use ($domain): void {
            Issue::query()->where('domain_id', $domain->id)->toBase()->update(['domain_id' => null]);
            $domain->delete();
        });
    }
}
