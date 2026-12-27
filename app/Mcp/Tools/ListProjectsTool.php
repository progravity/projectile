<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\Project;
use App\Support\WaitingOnYou;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_projects')]
#[Title('List projects')]
#[Description('Every project, with the first step of its Pick up here that is not done and how many things wait on a person.')]
#[IsReadOnly]
class ListProjectsTool extends ProjectileTool
{
    protected function reply(Input $input): string|array
    {
        $waiting = WaitingOnYou::counts($this->account());

        return ['projects' => $this->account()->projects()->with('nextStep')->orderBy('name')->get(['id', 'prefix', 'name'])
            ->map(fn (Project $project): array => [
                'prefix' => $project->prefix,
                'name' => $project->name,
                'next_step' => $project->nextStep?->text,
                'waiting_on_you' => $waiting[$project->id] ?? 0,
            ])->all()];
    }
}
