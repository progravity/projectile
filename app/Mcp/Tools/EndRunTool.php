<?php

namespace App\Mcp\Tools;

use App\Actions\Runs\EndRun;
use App\Enums\RunResult;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('end_run')]
#[Title('End run')]
#[Description('End a run with its result. Nothing more can be started in it. First write what to do next with write_pick_up_here.')]
class EndRunTool extends ProjectileTool
{
    protected const bool FOR_BUILDERS = true;

    public function __construct(
        private EndRun $endRun,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'run' => $schema->string()->description('Run ID')->required(),
            'result' => $schema->string()->enum(array_values(array_diff(array_column(RunResult::cases(), 'value'), [RunResult::Running->value])))->required(),
            'summary' => $schema->string()->description('Markdown'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $run = $this->endRun->handle(
            $this->runToChange($input->string('run')),
            RunResult::from($input->string('result')),
            $input->only('summary'),
        );
        $health = $run->epic?->health();

        return "Ended the run {$run->public_id} as {$run->result->label()}.".($health === null ? '' : " The epic is {$health->label()}.");
    }
}
