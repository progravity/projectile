<?php

namespace App\Actions\Epics;

use App\Models\Epic;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Used with ValidatesInput.
 */
trait ValidatesEpics
{
    /**
     * @return array<int, string>
     */
    protected function epicNameRules(): array
    {
        return ['string', 'max:100'];
    }

    /**
     * The rules for the written parts and the run settings.
     *
     * @return array<string, array<int, string>>
     */
    protected function epicPartRules(): array
    {
        return [
            'outcome' => $this->markdownRules(),
            'done_means' => $this->markdownRules(),
            'not_included' => $this->markdownRules(),
            'after_run' => $this->markdownRules(),
            'repository' => ['nullable', ...$this->oneLineRules()],
            'branch' => ['nullable', ...$this->oneLineRules()],
            'commit_message_form' => ['nullable', ...$this->oneLineRules()],
            'time_cap_hours' => $this->timeCapRules(),
        ];
    }

    /**
     * The slug an epic gets from its name, refused if the project already has it.
     */
    protected function epicSlug(string $name, int $projectId, ?Epic $except = null): string
    {
        $slug = Str::slug($name);

        if ($slug === '') {
            throw ValidationException::withMessages(['name' => __('The name needs at least one letter or number.')]);
        }

        $taken = Epic::query()->where('project_id', $projectId)->where('slug', $slug)
            ->when($except !== null, fn ($epics) => $epics->whereKeyNot($except?->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'name' => __('Another epic in this project already has the slug :slug.', ['slug' => $slug]),
            ]);
        }

        return $slug;
    }
}
