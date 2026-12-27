<?php

namespace App\Mcp\Tools;

use App\Actions\FollowUps\AddFollowUp;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('add_follow_up')]
#[Title('Add follow-up')]
#[Description('Leave something for a person to decide or do, with the run and issue it came from.')]
class AddFollowUpTool extends ProjectileTool
{
    protected const bool FOR_BUILDERS = true;

    public function __construct(
        private AddFollowUp $addFollowUp,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB')->required(),
            'text' => $schema->string()->required(),
            'run' => $schema->string()->description('Run ID it came from'),
            'issue' => $schema->string()->description('Issue it came from, such as CB-24'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $followUp = $this->addFollowUp->handle(
            $this->project($input->string('project')),
            $this->integration(),
            $input->only('text'),
            $input->has('run') ? $this->run($input->string('run')) : null,
            $input->has('issue') ? $this->issue($input->string('issue')) : null,
        );

        return "Added the follow-up {$followUp->public_id}.";
    }
}
