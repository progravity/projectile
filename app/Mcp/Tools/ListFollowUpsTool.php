<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\FollowUp;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_follow_ups')]
#[Title('List follow-ups')]
#[Description('Follow-ups, newest first, 50 at a time. Open ones unless asked for others.')]
#[IsReadOnly]
class ListFollowUpsTool extends ProjectileTool
{
    use DescribesRecords;

    private const int PER_PAGE = 50;

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB'),
            'state' => $schema->string()->enum(['open', 'closed', 'all']),
            'page' => $schema->integer()->description('From 1'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $state = $input->optionalString('state') ?? 'open';

        $page = $this->account()->followUps()
            ->with(['author', 'project:id,prefix', 'run', 'issue.project:id,prefix', 'becameIssue.project:id,prefix'])
            ->when($input->has('project'), fn (Builder $query) => $query->whereBelongsTo($this->project($input->string('project'))))
            ->when($state === 'open', fn (Builder $query) => $query->whereNull('closed_at'))
            ->when($state === 'closed', fn (Builder $query) => $query->whereNotNull('closed_at'))
            ->orderByDesc('id')->paginate(self::PER_PAGE, page: max(1, $input->integer('page', 1)));

        return [
            'follow_ups' => $page->getCollection()->map(fn (FollowUp $followUp): array => [
                ...$this->followUpFacts($followUp),
                'project' => $followUp->project->prefix,
                'open' => $followUp->isOpen(),
                'became' => $followUp->becameIssue?->identifier(),
            ])->all(),
            'total' => $page->total(),
            'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
        ];
    }
}
