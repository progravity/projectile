<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\Project;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_projects')]
#[Title('List projects')]
#[Description('Every project, by prefix and name.')]
#[IsReadOnly]
class ListProjectsTool extends ProjectileTool
{
    protected function reply(Input $input): string|array
    {
        return ['projects' => $this->account()->projects()->orderBy('name')->get(['prefix', 'name'])
            ->map(fn (Project $project): array => ['prefix' => $project->prefix, 'name' => $project->name])->all()];
    }
}
