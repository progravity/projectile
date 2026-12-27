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
#[Description('End a run with its result. Nothing more can be started in it.')]
class EndRunTool extends ProjectileTool
{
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
            $this->run($input->string('run')),
            RunResult::from($input->string('result')),
            $input->only('summary'),
        );
        $health = $run->epic?->health();

        return "Ended the run {$run->public_id} as {$run->result->label()}.".($health === null ? '' : " The epic is {$health->label()}.");
    }
}
