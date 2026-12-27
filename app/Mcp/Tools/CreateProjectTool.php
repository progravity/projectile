<?php

namespace App\Mcp\Tools;

use App\Actions\Projects\AddDomain;
use App\Actions\Projects\CreateProject;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('create_project')]
#[Title('Create project')]
#[Description('Create a project.')]
class CreateProjectTool extends ProjectileTool
{
    public function __construct(
        private CreateProject $createProject,
        private AddDomain $addDomain,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required(),
            'prefix' => $schema->string()->description('2 to 5 capital letters, for its issue identifiers')->required(),
            'description' => $schema->string()->description('Markdown'),
            'domains' => $schema->array()->items($schema->string())->description('Names of areas to sort issues by'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $project = $this->createProject->handle($this->account(), $input->only('name', 'prefix', 'description'));

        foreach ($input->strings('domains') as $name) {
            $this->addDomain->handle($project, ['name' => $name]);
        }

        return "Created the project {$project->prefix}: {$project->name}.";
    }
}
