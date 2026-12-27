<?php

namespace App\Mcp\Tools;

use App\Actions\Runs\StartRunEntry;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('start_entry')]
#[Title('Start entry')]
#[Description('Start work on an issue in a run. A run on an epic takes only the next issue in the run order.')]
class StartEntryTool extends ProjectileTool
{
    protected const bool FOR_BUILDERS = true;

    public function __construct(
        private StartRunEntry $startEntry,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'run' => $schema->string()->description('Run ID')->required(),
            'issue' => $schema->string()->description('Such as CB-24')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $issue = $this->startEntry->handle($this->runToChange($input->string('run')), $input->string('issue'))->issue;

        return "Started {$issue->identifier()}. It is now {$issue->status->name}.";
    }
}
