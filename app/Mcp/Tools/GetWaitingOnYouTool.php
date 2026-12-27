<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\FollowUp;
use App\Models\Issue;
use App\Support\WaitingOnYou;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_waiting_on_you')]
#[Title('Get waiting on you')]
#[Description('What a project needs a person for: issues in review with their question, open follow-ups, and Manual and Found issues not dealt with.')]
#[IsReadOnly]
class GetWaitingOnYouTool extends ProjectileTool
{
    use DescribesRecords;

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $project = $this->project($input->string('project'));
        $waiting = WaitingOnYou::in($project);

        if ($waiting->count() === 0) {
            return "Nothing in {$project->prefix} is waiting.";
        }

        $facts = fn (Issue $issue): array => ['issue' => $issue->identifier(), 'title' => $issue->title];

        return [
            'in_review' => $waiting->inReview->map(fn (Issue $issue): array => [
                ...$facts($issue), 'question' => $issue->latestRunEntry?->question,
            ])->all(),
            'follow_ups' => $waiting->followUps->map(fn (FollowUp $followUp): array => $this->followUpFacts($followUp))->all(),
            'manual' => $waiting->manual->map($facts)->all(),
            'found' => $waiting->found->map($facts)->all(),
        ];
    }
}
