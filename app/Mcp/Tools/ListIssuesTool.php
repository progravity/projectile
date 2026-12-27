<?php

namespace App\Mcp\Tools;

use App\Enums\StatusKind;
use App\Mcp\Input;
use App\Mcp\Refusal;
use App\Models\Domain;
use App\Models\Issue;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_issues')]
#[Title('List issues')]
#[Description('Issues, newest first, 50 at a time. Every filter is optional.')]
#[IsReadOnly]
class ListIssuesTool extends ProjectileTool
{
    private const int PER_PAGE = 50;

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB'),
            'epic' => $schema->string()->description('Such as CB/online-booking'),
            'status' => $schema->string()->enum(StatusKind::class),
            'label' => $schema->string()->description('Label ID'),
            'domain' => $schema->string()->description('Domain ID'),
            'ready' => $schema->boolean()->description('Marked ready for Claude Code'),
            'title' => $schema->string()->description('Words that must all be in the title'),
            'page' => $schema->integer()->description('From 1'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $issues = $this->account()->issues()
            ->select(['id', 'project_id', 'number', 'title', 'status_id', 'is_ready'])
            ->with(['project:id,prefix', 'status'])
            ->when($input->has('project'), fn (Builder $query) => $query
                ->whereBelongsTo($this->project($input->string('project'))))
            ->when($input->has('epic'), fn (Builder $query) => $query
                ->whereRelation('epicIssue', 'epic_id', $this->epic($input->string('epic'))->id))
            ->when($input->has('status'), fn (Builder $query) => $query
                ->whereRelation('status', 'kind', $input->string('status')))
            ->when($input->has('label'), fn (Builder $query) => $query
                ->whereHas('labels', fn (Builder $labels) => $labels->whereKey($this->labelKey($input->string('label')))))
            ->when($input->has('domain'), fn (Builder $query) => $query
                ->where('domain_id', $this->domainKey($input->string('domain'))))
            ->when($input->has('ready'), fn (Builder $query) => $query->where('is_ready', $input->boolean('ready')));

        foreach (Str::of($input->string('title'))->squish()->explode(' ')->filter() as $word) {
            $issues->whereLike('title', '%'.addcslashes($word, '\\%_').'%');
        }

        $page = $issues->orderByDesc('id')->paginate(self::PER_PAGE, page: max(1, $input->integer('page', 1)));

        return [
            'issues' => $page->getCollection()->map(fn (Issue $issue): array => [
                'issue' => $issue->identifier(),
                'title' => $issue->title,
                'status' => $issue->status->kind->value,
                'ready' => $issue->is_ready,
            ])->all(),
            'total' => $page->total(),
            'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
        ];
    }

    private function labelKey(string $publicId): int
    {
        return $this->account()->labels()->where('public_id', $publicId)->first()->id
            ?? throw new Refusal("There is no label {$publicId}. get_account lists the labels.");
    }

    private function domainKey(string $publicId): int
    {
        return Domain::query()->where('account_id', $this->account()->id)->where('public_id', $publicId)->first()->id
            ?? throw new Refusal("There is no domain {$publicId}. get_project lists the domains.");
    }
}
