<?php

namespace App\Actions\Accounts;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Account;
use App\Models\Change;

class ChangeIssueTemplate
{
    use ValidatesInput;

    /**
     * Change the text a new issue starts with, and the headings an issue needs
     * before it can be marked ready.
     *
     * @param  array<string, mixed>  $input  template, headings
     */
    public function handle(Account $account, array $input): Account
    {
        $validated = $this->validate($input, [
            'template' => ['present', ...$this->markdownRules()],
            'headings' => ['present', 'array', 'list', 'max:20'],
            'headings.*' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
        ], ['headings.*.distinct' => __('Give each heading once.')]);

        $account->issue_template = $validated['template'];
        $account->issue_headings = $validated['headings'];
        $account->save();

        if ($account->wasChanged(['issue_template', 'issue_headings'])) {
            Change::record($account, __('changed the issue template'));
        }

        return $account;
    }
}
