<?php

namespace App\Actions\Runs;

/**
 * Used with ValidatesInput.
 */
trait ValidatesRuns
{
    /**
     * @return array<int, string>
     */
    protected function modelRules(): array
    {
        return ['string', 'max:100'];
    }

    /**
     * The rules for what a run records besides its model.
     *
     * @return array<string, array<int, string>>
     */
    protected function runFactRules(): array
    {
        return [
            'effort' => ['nullable', 'string', 'max:50'],
            'starting_commit' => ['nullable', 'string', 'max:64'],
            'time_cap_hours' => $this->timeCapRules(),
            'summary' => $this->markdownRules(),
        ];
    }

    /**
     * The rules for the four written parts of an entry.
     *
     * @return array<string, array<int, string>>
     */
    protected function entryPartRules(): array
    {
        return array_fill_keys(
            ['deviations', 'noticed', 'deploy_notes', 'draft_copy'],
            ['sometimes', ...$this->markdownRules()],
        );
    }
}
