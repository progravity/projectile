<?php

namespace App\Mcp\Tools;

use App\Actions\Runs\UpdateRun;
use App\Actions\Runs\UpdateRunEntry;
use App\Mcp\Input;
use App\Mcp\Refusal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('update_run')]
#[Title('Update run')]
#[Description('Change a run\'s summary, or the written parts of its entry for an issue. Send only what changes.')]
class UpdateRunTool extends ProjectileTool
{
    protected const bool FOR_BUILDERS = true;

    public function __construct(
        private UpdateRun $updateRun,
        private UpdateRunEntry $updateEntry,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'run' => $schema->string()->description('Run ID')->required(),
            'summary' => $schema->string()->description('Markdown'),
            'issue' => $schema->string()->description('Whose entry to change, such as CB-24'),
            'deviations' => $schema->string()->description('Markdown'),
            'noticed' => $schema->string()->description('Markdown'),
            'deploy_notes' => $schema->string()->description('Markdown'),
            'draft_copy' => $schema->string()->description('Markdown'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $run = $this->runToChange($input->string('run'));
        $parts = $input->only('deviations', 'noticed', 'deploy_notes', 'draft_copy');

        if ($parts !== [] && ! $input->has('issue')) {
            throw new Refusal('Name the issue whose entry to change.');
        }

        $this->updateRun->handle($run, $input->only('summary'));

        if ($input->has('issue')) {
            $this->updateEntry->handle($this->runEntry($run, $input->string('issue')), $parts);
        }

        return $this->changed($run->public_id);
    }
}
