<?php

namespace App\Actions\Epics;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Epic;

class UpdateEpic
{
    use ValidatesEpics;
    use ValidatesInput;

    /**
     * Change the given fields. A new name gives the epic a new slug.
     *
     * @param  array<string, mixed>  $input  any of name, summary, outcome, done_means, not_included,
     *                                       after_run, repository, branch, commit_message_form, time_cap_hours
     */
    public function handle(Epic $epic, array $input): Epic
    {
        $validated = $this->validate($input, [
            'name' => ['sometimes', 'required', ...$this->epicNameRules()],
            'summary' => ['sometimes', 'required', ...$this->oneLineRules()],
            ...array_map(fn (array $rules): array => ['sometimes', ...$rules], $this->epicPartRules()),
        ], $this->oneLineMessages());

        if (isset($validated['name'])) {
            $epic->slug = $this->epicSlug($validated['name'], $epic->project_id, $epic);
        }

        $epic->fill($validated)->save();

        return $epic;
    }
}
