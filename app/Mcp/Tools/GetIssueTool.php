<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\Comment;
use App\Models\Issue;
use App\Models\Label;
use App\Models\RunEntry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_issue')]
#[Title('Get issue')]
#[Description('One issue in full. Its comments and what each run did on it come only when asked for.')]
#[IsReadOnly]
class GetIssueTool extends ProjectileTool
{
    use DescribesRecords;

    public function schema(JsonSchema $schema): array
    {
        return [
            'issue' => $schema->string()->description('Such as CB-24')->required(),
            'with' => $schema->array()->items($schema->string()->enum(['comments', 'runs'])),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $issue = $this->issue($input->string('issue'))->load([
            'project', 'status', 'domain', 'labels', 'author', 'needs.project', 'needs.status', 'epicIssue.epic.project', 'epicIssue.milestone',
        ]);
        $place = $issue->epicIssue;

        return [
            'id' => $issue->public_id,
            'issue' => $issue->identifier(),
            'title' => $issue->title,
            'status' => $issue->status->kind->value,
            'ready' => $issue->is_ready,
            'labels' => $issue->labels->map(fn (Label $label): array => ['id' => $label->public_id, 'name' => $label->name])->all(),
            'domain' => $issue->domain === null ? null : ['id' => $issue->domain->public_id, 'name' => $issue->domain->name],
            'needs' => $issue->needs->map(fn (Issue $needed): array => [
                'issue' => $needed->identifier(), 'status' => $needed->status->kind->value,
            ])->all(),
            'epic' => $place === null ? null : [
                'epic' => $place->epic->reference(),
                'position' => $place->position,
                'left_out' => $place->left_out_reason,
                'delivers' => $place->delivers,
                'milestone' => $place->milestone?->name,
            ],
            'author' => $issue->byline(),
            'from_follow_up' => $issue->madeFromFollowUp?->public_id,
            'description' => $issue->description,
            'agent_notes' => $issue->agent_notes,
            'comments' => in_array('comments', $input->strings('with'), true)
                ? $issue->comments()->with('author')->get()->map(fn (Comment $comment): array => [
                    'author' => $comment->byline(), 'at' => $comment->created_at->toIso8601String(), 'body' => $comment->body,
                ])->all()
                : null,
            'runs' => in_array('runs', $input->strings('with'), true)
                ? $issue->runEntries()->with('run.author')->get()->map(fn (RunEntry $entry): array => [
                    'run' => $entry->run->public_id, 'author' => $entry->run->byline(), ...$this->entryFacts($entry),
                ])->all()
                : null,
        ];
    }
}
