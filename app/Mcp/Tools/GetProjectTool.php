<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Epic;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_project')]
#[Title('Get project')]
#[Description('One project: its description, domains, epics and documents.')]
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
            'prefix' => $project->prefix,
            'name' => $project->name,
            'description' => $project->description,
            'domains' => $project->domains->map(fn (Domain $domain): array => [
                'id' => $domain->public_id, 'name' => $domain->name,
            ])->all(),
            'epics' => $project->epics()->orderBy('id')->get()->map(fn (Epic $epic): array => [
                'epic' => "{$project->prefix}/{$epic->slug}", 'name' => $epic->name, 'status' => $epic->status->value,
            ])->all(),
            'documents' => $project->documents()->orderBy('title')->get(['public_id', 'title'])->map(fn (Document $document): array => [
                'id' => $document->public_id, 'title' => $document->title,
            ])->all(),
        ];
    }
}
