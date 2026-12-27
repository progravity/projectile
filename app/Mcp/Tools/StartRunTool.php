<?php

namespace App\Mcp\Tools;

use App\Actions\Runs\StartRun;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('start_run')]
#[Title('Start run')]
#[Description('Start a run on an epic or on a single issue. Then start an entry for each issue as you take it.')]
class StartRunTool extends ProjectileTool
{
    protected const bool FOR_BUILDERS = true;

    public function __construct(
        private StartRun $startRun,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'on' => $schema->string()->description('An epic (CB/online-booking) or an issue (CB-24)')->required(),
            'model' => $schema->string()->description('The model you are. Required unless your integration has a fixed one'),
            'effort' => $schema->string(),
            'starting_commit' => $schema->string(),
            'time_cap_hours' => $schema->integer()->description('The epic\'s own unless given'),
            'summary' => $schema->string()->description('Markdown'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $on = $input->string('on');
        $run = $this->startRun->handle(
            str_contains($on, '/') ? $this->epic($on) : $this->issue($on),
            $this->integration(),
            $input->only('model', 'effort', 'starting_commit', 'time_cap_hours', 'summary'),
        );

        return "Started the run {$run->public_id} on {$on} as {$run->model}.";
    }
}
