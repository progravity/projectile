<?php

namespace App\Mcp\Tools;

use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\CreateEpic;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('create_epic')]
#[Title('Create epic')]
#[Description('Create a planned epic. Fill its run order with arrange_epic.')]
class CreateEpicTool extends ProjectileTool
{
    public function __construct(
        private CreateEpic $createEpic,
        private AddMilestone $addMilestone,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB')->required(),
            'name' => $schema->string()->description('Its slug is made from this')->required(),
            'summary' => $schema->string()->description('One line')->required(),
            'outcome' => $schema->string()->description('Markdown'),
            'done_means' => $schema->string()->description('What done means, in Markdown'),
            'not_included' => $schema->string()->description('What is not part of it, in Markdown'),
            'after_run' => $schema->string()->description('What comes after the run, in Markdown'),
            'repository' => $schema->string(),
            'branch' => $schema->string(),
            'commit_message_form' => $schema->string(),
            'time_cap_hours' => $schema->integer(),

            'milestones' => $schema->array()->items($schema->string())->description('Names'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $epic = $this->createEpic->handle($this->project($input->string('project')), $this->integration(), $input->only(
            'name', 'summary', 'outcome', 'done_means', 'not_included', 'after_run', 'repository', 'branch', 'commit_message_form', 'time_cap_hours',
        ));

        foreach ($input->strings('milestones') as $name) {
            $this->addMilestone->handle($epic, ['name' => $name]);
        }

        return "Created the epic {$epic->reference()}.";
    }
}
