<?php

namespace App\Actions\FollowUps;

use App\Actions\Issues\CreateIssue;
use App\Contracts\Author;
use App\Models\FollowUp;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TurnFollowUpIntoIssue
{
    use LocksFollowUps;

    public function __construct(private CreateIssue $createIssue) {}

    /**
     * File an issue for a follow-up in its project's backlog, and close the
     * follow-up. Unless they are given, the title is the follow-up's first line
     * and the description its whole text.
     *
     * @param  array<string, mixed>  $input  any of title, description
     */
    public function handle(FollowUp $followUp, Author&Model $author, array $input = []): Issue
    {
        return DB::transaction(function () use ($followUp, $author, $input): Issue {
            $followUp = $this->lockOpen($followUp);

            $issue = $this->createIssue->handle($followUp->project, $author, [
                'title' => Str::limit(Str::before($followUp->text, "\n"), 250),
                'description' => $followUp->text,
                ...$input,
            ]);

            $followUp->becameIssue()->associate($issue);
            $followUp->closed_at = now();
            $followUp->save();

            return $issue;
        });
    }
}
