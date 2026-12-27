<?php

namespace App\Actions\Issues;

use App\Models\Domain;
use App\Models\Issue;
use Illuminate\Validation\ValidationException;

class SetIssueDomain
{
    /**
     * Give an issue one of its project's domains, by public ID, or none.
     */
    public function handle(Issue $issue, ?string $domainId): Issue
    {
        $domain = $domainId === null
            ? null
            : $issue->project->domains()->where('public_id', $domainId)->first();

        if ($domainId !== null && ! $domain instanceof Domain) {
            throw ValidationException::withMessages([
                'domain' => __('Choose one of the project\'s domains.'),
            ]);
        }

        $issue->domain()->associate($domain);
        $issue->save();

        return $issue;
    }
}
