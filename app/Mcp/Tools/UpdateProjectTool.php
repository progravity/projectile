<?php

namespace App\Mcp\Tools;

use App\Actions\Projects\AddDomain;
use App\Actions\Projects\RemoveDomain;
use App\Actions\Projects\RenameDomain;
use App\Actions\Projects\UpdateProject;
use App\Actions\WorkflowFacts\SetWorkflowFacts;
use App\Enums\WorkflowFact;
use App\Mcp\Input;
use App\Mcp\Refusal;
use App\Models\Domain;
use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('update_project')]
#[Title('Update project')]
#[Description('Change a project, its domains or its workflow facts. Send only what changes.')]
class UpdateProjectTool extends ProjectileTool
{
    public function __construct(
        private UpdateProject $updateProject,
        private AddDomain $addDomain,
        private RenameDomain $renameDomain,
        private RemoveDomain $removeDomain,
        private SetWorkflowFacts $setFacts,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB')->required(),
            'name' => $schema->string(),
            'prefix' => $schema->string()->description('A new prefix, only while it has no issues'),
            'description' => $schema->string()->description('Replaces all of it. Use edit_text for a part')->nullable(),
            'add_domains' => $schema->array()->items($schema->string())->description('Names'),
            'rename_domains' => $schema->array()->items($schema->object(['id' => $schema->string()->required(), 'name' => $schema->string()->required()])),
            'remove_domains' => $schema->array()->items($schema->string())->description('Domain IDs. Their issues stay'),
            'workflow' => $schema->object(array_combine(
                array_column(WorkflowFact::cases(), 'value'),
                array_map(fn (WorkflowFact $fact): Type => $schema->string()->nullable(), WorkflowFact::cases()),
            ))->description('How work is done in its repo. Null takes the account\'s own'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $project = $this->project($input->string('project'));
        $this->updateProject->handle($project, $input->only('name', 'prefix', 'description'));

        foreach ($input->strings('remove_domains') as $id) {
            $this->removeDomain->handle($this->domain($project, $id));
        }

        foreach ($input->renames('rename_domains') as $id => $name) {
            $this->renameDomain->handle($this->domain($project, $id), ['name' => $name]);
        }

        foreach ($input->strings('add_domains') as $name) {
            $this->addDomain->handle($project, ['name' => $name]);
        }

        $this->setFacts->handle($project, $input->object('workflow'));

        return $this->changed($project->prefix);
    }

    private function domain(Project $project, string $publicId): Domain
    {
        return $project->domains()->where('public_id', $publicId)->first()
            ?? throw new Refusal("{$project->prefix} has no domain {$publicId}. get_project lists its domains.");
    }
}
