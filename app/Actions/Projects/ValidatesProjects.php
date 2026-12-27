<?php

namespace App\Actions\Projects;

use App\Models\Project;
use Illuminate\Validation\Rule;

trait ValidatesProjects
{
    /**
     * @return array<int, string>
     */
    protected function nameRules(): array
    {
        return ['string', 'max:255'];
    }

    /**
     * @return array<int, mixed>
     */
    protected function prefixRules(int $accountId, ?Project $except = null): array
    {
        $unique = Rule::unique(Project::class)->where('account_id', $accountId);

        return [
            'string',
            'regex:/\A[A-Z]{2,5}\z/',
            $except === null ? $unique : $unique->ignore($except),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function projectMessages(): array
    {
        return [
            'prefix.regex' => __('The prefix must be 2 to 5 capital letters.'),
            'prefix.unique' => __('Another project already uses this prefix.'),
        ];
    }
}
