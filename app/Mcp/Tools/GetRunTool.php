<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\RunEntry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_run')]
#[Title('Get run')]
#[Description('One run with its summary and an entry for each issue it worked.')]
#[IsReadOnly]
class GetRunTool extends ProjectileTool
{
    use DescribesRecords;

    public function schema(JsonSchema $schema): array
    {
        return [
            'run' => $schema->string()->description('Run ID')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $run = $this->run($input->string('run'))->load(['author', 'epic.project', 'issue.project', 'entries.issue.project']);

        return [
            'run' => $run->public_id,
            'on' => $run->epic?->reference() ?? $run->issue?->identifier(),
            'result' => $run->result->value,
            'author' => $this->nameOf($run->author),
            ...$run->only(['model', 'effort', 'starting_commit', 'time_cap_hours']),
            'started_at' => $run->started_at->toIso8601String(),
            'ended_at' => $run->ended_at?->toIso8601String(),
            'summary' => $run->summary,
            'entries' => $run->entries->map(fn (RunEntry $entry): array => [
                'issue' => $entry->issue->identifier(), 'title' => $entry->issue->title, ...$this->entryFacts($entry),
            ])->all(),
        ];
    }
}
