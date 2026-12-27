<?php

namespace App\Mcp\Tools;

use App\Actions\PickUp\WritePickUp;
use App\Mcp\Input;
use App\Mcp\Refusal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('write_pick_up_here')]
#[Title('Write Pick up here')]
#[Description('Replace a project\'s whole Pick up here: the steps to take next, in order. get_project shows the list it replaces.')]
class WritePickUpHereTool extends ProjectileTool
{
    protected const bool FOR_BUILDERS = true;

    public function __construct(
        private WritePickUp $writePickUp,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB')->required(),
            'steps' => $schema->array()->items($schema->object([
                'text' => $schema->string()->description('What to do')->required(),
                'command' => $schema->string()->description('The exact command or prompt to copy, if there is one'),
            ]))->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $project = $this->project($input->string('project'));
        $steps = $input->objects('steps');

        if ($steps === []) {
            throw new Refusal('Give at least one step.');
        }

        $this->writePickUp->handle($project, $this->integration(), ['steps' => $steps]);

        return "{$project->prefix}: wrote Pick up here, ".count($steps).(count($steps) === 1 ? ' step.' : ' steps.');
    }
}
