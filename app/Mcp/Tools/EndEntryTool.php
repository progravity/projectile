<?php

namespace App\Mcp\Tools;

use App\Actions\Runs\RecordRunOutcome;
use App\Enums\RunOutcome;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('end_entry')]
#[Title('End entry')]
#[Description('End work on an issue in a run with an outcome, which sets the issue\'s status.')]
class EndEntryTool extends ProjectileTool
{
    protected const bool FOR_BUILDERS = true;

    public function __construct(
        private RecordRunOutcome $recordOutcome,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'run' => $schema->string()->description('Run ID')->required(),
            'issue' => $schema->string()->description('Such as CB-24')->required(),
            'outcome' => $schema->string()->enum(RunOutcome::class)->required(),
            'commit' => $schema->string(),
            'checks_passed' => $schema->boolean(),
            'question' => $schema->string()->description('What must be decided. Required for needs_review'),
            'note' => $schema->string()->description('The side branch for set_aside, or what blocks it for stopped'),
            'deviations' => $schema->string()->description('Markdown'),
            'noticed' => $schema->string()->description('Markdown'),
            'deploy_notes' => $schema->string()->description('Markdown'),
            'draft_copy' => $schema->string()->description('Markdown'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $outcome = RunOutcome::from($input->string('outcome'));
        $entry = $this->recordOutcome->handle(
            $this->runEntry($this->runToChange($input->string('run')), $input->string('issue')),
            $outcome,
            $input->only('commit', 'checks_passed', 'question', 'note', 'deviations', 'noticed', 'deploy_notes', 'draft_copy'),
        );

        return "Ended {$entry->issue->identifier()} as {$outcome->label()}. It is now {$entry->issue->status->name}.";
    }
}
