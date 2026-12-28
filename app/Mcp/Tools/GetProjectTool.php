<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\PickUpStep;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_project')]
#[Title('Get project')]
#[Description('One project: its Pick up here, what is next up, its workflow facts, description, domains, epics, latest run and documents.')]
#[IsReadOnly]
class GetProjectTool extends ProjectileTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $project = $this->project($input->string('project'));

        return [
            'id' => $project->public_id,
            'prefix' => $project->prefix,
            'name' => $project->name,
            'pick_up_here' => $project->pickUpList === null ? null : [
                'author' => $project->pickUpList->byline(),
                'written_at' => $project->pickUpList->written_at->toIso8601String(),
                'steps' => $project->pickUpSteps->map(fn (PickUpStep $step): array => [
                    'text' => $step->text, 'command' => $step->command, 'done' => $step->is_done,
                ])->all(),
            ],
            'next_up' => $project->nextUp()->map(fn (EpicIssue $row): array => [
                'issue' => $row->issue->identifier(),
                'title' => $row->issue->title,
                'epic' => "{$project->prefix}/{$row->epic->slug}",
                'cannot_start' => $row->obstacle(),
            ])->all(),
            'workflow' => $project->workflowFacts(),
            'description' => $project->description,
            'domains' => $project->domains->map(fn (Domain $domain): array => [
                'id' => $domain->public_id, 'name' => $domain->name,
            ])->all(),
            'epics' => $project->epics()->with(Epic::PROGRESS)->orderBy('id')->get()->map(fn (Epic $epic): array => [
                'epic' => "{$project->prefix}/{$epic->slug}", 'name' => $epic->name, 'status' => $epic->status->value,
                'health' => $epic->health()?->value,
                'progress' => $epic->progress()->total === 0 ? null : "{$epic->progress()->finished} of {$epic->progress()->total}",
            ])->all(),
            'latest_run' => $project->runs()->latest('id')->first()?->public_id,
            'documents' => $project->documents()->orderBy('title')->get(['public_id', 'title', 'is_featured'])->map(fn (Document $document): array => [
                'id' => $document->public_id, 'title' => $document->title, 'featured' => $document->is_featured ?: null,
            ])->all(),
        ];
    }
}
