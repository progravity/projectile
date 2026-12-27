<?php

namespace App\Actions\Accounts;

use App\Enums\StatusKind;
use App\Models\Account;
use App\Models\Label;

class AddAccountDefaults
{
    /**
     * Label names, with the group each belongs to.
     */
    private const array LABELS = [
        Label::FOUND => null,
        Label::MANUAL => null,
        'Bug' => 'Type',
        'Feature' => 'Type',
        'Improvement' => 'Type',
        'Idea' => 'Type',
    ];

    /**
     * The headings an issue needs before it can be marked ready.
     */
    private const array ISSUE_HEADINGS = ['Context', 'What should happen', 'Constraints', 'Done when', 'How to check'];

    /**
     * Give an account the statuses, labels and issue template it starts with. Any it already
     * has are left as they are.
     */
    public function handle(Account $account): void
    {
        foreach (StatusKind::cases() as $kind) {
            $account->statuses()->firstOrCreate(['kind' => $kind], ['name' => $kind->defaultName()]);
        }

        foreach (self::LABELS as $name => $group) {
            $account->labels()->firstOrCreate(['name' => $name], ['group' => $group]);
        }

        if ($account->issue_headings === null) {
            $account->issue_headings = self::ISSUE_HEADINGS;
            $account->issue_template = '## '.implode("\n\n## ", self::ISSUE_HEADINGS)."\n";
            $account->save();
        }
    }
}
