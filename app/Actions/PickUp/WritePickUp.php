<?php

namespace App\Actions\PickUp;

use App\Actions\Concerns\ValidatesInput;
use App\Contracts\Author;
use App\Models\Change;
use App\Models\Integration;
use App\Models\PickUpList;
use App\Models\Project;
use App\Models\Run;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WritePickUp
{
    use ValidatesInput;

    /**
     * Replace a project's whole Pick up here: the steps to take next, in
     * order. Written by an integration, it also counts for each run that
     * integration has going in the project, which cannot end without it.
     *
     * @param  array<string, mixed>  $input  steps, each with text, and optionally command and is_done
     */
    public function handle(Project $project, Author&Model $author, array $input): PickUpList
    {
        /** @var array{steps: list<array{text: string, command?: string|null, is_done?: bool}>} $validated */
        $validated = $this->validate($input, [
            'steps' => ['present', 'array', 'list', 'max:20'],
            'steps.*.text' => ['required', 'string', 'max:1000'],
            'steps.*.command' => ['nullable', 'string', 'max:15000'],
            'steps.*.is_done' => ['boolean'],
        ], ['steps.*.text.required' => __('Say what to do in step :position.')]);

        return DB::transaction(function () use ($project, $author, $validated): PickUpList {
            // One writing at a time, or two lists could mix.
            Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();

            $project->pickUpSteps()->delete();

            foreach ($validated['steps'] as $place => $input) {
                $command = trim($input['command'] ?? '');
                $step = $project->pickUpSteps()->make([
                    'text' => trim($input['text']),
                    'command' => $command === '' ? null : $command,
                    'is_done' => $input['is_done'] ?? false,
                ]);
                $step->account_id = $project->account_id;
                $step->position = $place + 1;
                $step->save();
            }

            $list = $project->pickUpList()->firstOrNew();
            $list->account_id = $project->account_id;
            $list->author()->associate($author);
            $list->stampAuthorModel();
            $list->written_at = now();
            $list->save();

            if ($author instanceof Integration) {
                Run::query()->whereBelongsTo($project)->whereMorphedTo('author', $author)->whereNull('ended_at')
                    ->update(['pick_up_written_at' => now()]);
            }

            Change::record($project, __('wrote Pick up here'), $author);
            $project->unsetRelation('pickUpSteps')->unsetRelation('pickUpList')->unsetRelation('nextStep');

            return $list;
        });
    }
}
