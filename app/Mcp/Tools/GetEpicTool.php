<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\EpicIssue;
use App\Models\Issue;
use App\Models\Milestone;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_epic')]
#[Title('Get epic')]
#[Description('One epic: its written parts, run settings, milestones, run order, the issues left out, and its health.')]
#[IsReadOnly]
class GetEpicTool extends ProjectileTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'epic' => $schema->string()->description('Such as CB/online-booking')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $epic = $this->epic($input->string('epic'))->load([
            'project', 'milestones', 'runOrder.milestone', 'leftOut.issue.project', 'leftOut.issue.status', 'latestRun.entries',
        ]);
        $rows = $epic->standing();

        return [
            'epic' => $epic->reference(),
            'name' => $epic->name,
            'summary' => $epic->summary,
            'author' => $epic->byline(),
            'status' => $epic->status->value,
            'health' => $epic->health()?->value,
            'latest_run' => $epic->latestRun?->public_id,
            ...$epic->only([
                'outcome', 'done_means', 'not_included', 'after_run', 'repository', 'branch', 'commit_message_form', 'time_cap_hours',
            ]),
            'milestones' => $epic->milestones->map(fn (Milestone $milestone): array => [
                'id' => $milestone->public_id, 'name' => $milestone->name, 'description' => $milestone->description,
            ])->all(),
            'next' => $epic->nextIssue()?->identifier(),
            'run_order' => $rows->map(fn (EpicIssue $row): array => [
                'position' => $row->position,
                'issue' => $row->issue->identifier(),
                'title' => $row->issue->title,
                'status' => $row->issue->status->kind->value,
                'ready' => $row->issue->is_ready,
                'delivers' => $row->delivers,
                'needs' => $row->issue->needs->map(fn (Issue $needed): string => $needed->identifier())->all(),
                'waits_on' => $row->isWaiting() ? $row->unfinishedNeeds()->map(fn (Issue $needed): string => $needed->identifier())->all() : null,
                'milestone' => $row->milestone?->name,
            ])->all(),
            'left_out' => $epic->leftOut->map(fn (EpicIssue $row): array => [
                'issue' => $row->issue->identifier(),
                'title' => $row->issue->title,
                'status' => $row->issue->status->kind->value,
                'reason' => $row->left_out_reason,
            ])->all(),
        ];
    }
}
