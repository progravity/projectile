<?php

namespace App\Actions\WorkflowFacts;

use App\Actions\Concerns\ValidatesInput;
use App\Enums\WorkflowFact;
use App\Models\Account;
use App\Models\Change;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SetWorkflowFacts
{
    use ValidatesInput;

    /**
     * Set the given facts for every project of an account, or for one project.
     * A project takes the account's value for one that is blank.
     *
     * @param  array<string, mixed>  $input  any of the workflow facts, by the value of its case
     */
    public function handle(Account|Project $holder, array $input): void
    {
        $rules = [];

        foreach (WorkflowFact::cases() as $fact) {
            $rules[$fact->value] = ['sometimes', 'nullable', ...($fact->isOneLine() ? $this->oneLineRules() : ['string', 'max:5000'])];
        }

        /** @var array<string, string|null> $given */
        $given = $this->validate($input, $rules, $this->oneLineMessages());

        DB::transaction(function () use ($holder, $given): void {
            // Read them again under a lock, so facts set meanwhile are not lost.
            $before = $holder->newQuery()->whereKey($holder->id)->lockForUpdate()->sole()->workflow_facts ?? [];
            $changed = array_keys(array_filter(
                $given,
                fn (?string $value, string $fact): bool => $value !== ($before[$fact] ?? null),
                ARRAY_FILTER_USE_BOTH,
            ));

            if ($changed === []) {
                return;
            }

            $holder->workflow_facts = array_filter([...$before, ...$given], fn (?string $value): bool => $value !== null);
            $holder->save();

            Change::record($holder, __('changed the workflow facts: :facts', [
                'facts' => implode(', ', array_map(fn (string $fact): string => Str::lower(WorkflowFact::from($fact)->label()), $changed)),
            ]));
        });
    }
}
