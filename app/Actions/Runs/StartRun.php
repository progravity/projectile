<?php

namespace App\Actions\Runs;

use App\Actions\Concerns\ValidatesInput;
use App\Contracts\Author;
use App\Enums\EpicStatus;
use App\Enums\RunResult;
use App\Models\Epic;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Run;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StartRun
{
    use ValidatesInput;
    use ValidatesRuns;

    /**
     * Start a run on an epic or on a single issue. A run on an epic takes the
     * epic's time cap unless it is given its own, and a planned epic moves to
     * In Progress. An integration's fixed model stands, whatever model is given.
     *
     * @param  array<string, mixed>  $input  model, effort, starting_commit, time_cap_hours, summary
     */
    public function handle(Epic|Issue $subject, Author&Model $author, array $input): Run
    {
        if ($author instanceof Integration && $author->model !== null) {
            $input['model'] = $author->model;
        }

        $run = new Run($this->validate($input, [
            'model' => ['required', ...$this->modelRules()],
            ...$this->runFactRules(),
        ], $author instanceof Integration ? ['model.required' => __('Say which model you are. This integration has no fixed model.')] : []));

        if ($subject instanceof Epic) {
            $run->epic()->associate($subject);
            $run->time_cap_hours ??= $subject->time_cap_hours;
        } else {
            $run->issue()->associate($subject);
        }

        $run->account_id = $subject->account_id;
        $run->project_id = $subject->project_id;
        $run->author()->associate($author);
        $run->result = RunResult::Running;
        $run->started_at = now();

        return DB::transaction(function () use ($run, $subject): Run {
            $run->save();

            if ($subject instanceof Epic && $subject->status === EpicStatus::Planned) {
                $subject->status = EpicStatus::InProgress;
                $subject->save();
            }

            return $run->refresh();
        });
    }
}
