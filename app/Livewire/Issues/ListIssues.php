<?php

namespace App\Livewire\Issues;

use App\Actions\Issues\CreateIssue;
use App\Enums\StatusKind;
use App\Livewire\Concerns\ActsInProject;
use App\Models\Account;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * A project's issues, grouped by status. Within one, newest first.
 */
class ListIssues extends Component
{
    use ActsInProject;

    /** The statuses, nearest to the user first. */
    private const array ORDER = [
        StatusKind::InReview, StatusKind::InProgress, StatusKind::Todo, StatusKind::Backlog, StatusKind::Done, StatusKind::Canceled,
    ];

    /** The statuses that are folded until they are opened. */
    private const array FOLDED = [StatusKind::Done, StatusKind::Canceled];

    /** How many issues a status shows at first. */
    private const int SHOWN = 50;

    #[Url]
    public string $status = '';

    #[Url]
    public string $label = '';

    #[Url]
    public string $domain = '';

    /** Empty for every issue, or "yes" or "no". */
    #[Url]
    public string $ready = '';

    /** @var array<array-key, mixed> The kinds of the folded statuses that are open. */
    public array $opened = [];

    /** @var array<array-key, mixed> The kinds of the statuses that show every issue. */
    public array $whole = [];

    /** @var array<string, mixed> The description starts as the account's template. */
    public array $issueForm = ['title' => '', 'description' => ''];

    public function mount(): void
    {
        $this->issueForm['description'] = $this->account()->issue_template ?? '';
    }

    /**
     * Open or fold a status.
     */
    public function toggle(string $kind): void
    {
        $this->opened = in_array($kind, $this->opened, true)
            ? array_values(array_diff($this->opened, [$kind]))
            : [...$this->opened, $kind];
    }

    /**
     * Show every issue of a status.
     */
    public function showAll(string $kind): void
    {
        $this->whole[] = $kind;
    }

    public function createIssue(CreateIssue $createIssue): void
    {
        $issue = $this->change(
            fn () => $createIssue->handle($this->project(), $this->user(), $this->issueForm),
            'issueForm',
        );

        $this->redirectRoute('issues.show', $issue->identifier(), navigate: true);
    }

    public function render(): View
    {
        $account = $this->account();
        $project = $this->project();

        return view('livewire.issues.list-issues', [
            'account' => $account,
            'project' => $project,
            'domains' => $project->domains,
            'statuses' => $account->statuses,
            'labels' => $account->labels,
            'groups' => $this->groups($account, $project),
        ])->title(__('Issues in :project', ['project' => $project->name]))
            ->layoutData(['project' => $project, 'section' => 'issues']);
    }

    /**
     * Each status that has issues to show: how many, whether it can be folded,
     * and the issues, or null while it is folded.
     *
     * @return list<array{status: Status, count: int, folds: bool, issues: Collection<int, Issue>|null}>
     */
    private function groups(Account $account, Project $project): array
    {
        $counts = $this->issues($project)->toBase()->selectRaw('status_id, count(*) as issues')
            ->groupBy('status_id')->pluck('issues', 'status_id');
        $groups = [];

        foreach (self::ORDER as $kind) {
            $status = $account->statuses->firstOrFail('kind', $kind);
            $count = $counts[$status->id] ?? 0;

            if (! is_numeric($count) || (int) $count === 0) {
                continue;
            }

            // Asking for one status is asking to see it.
            $folds = in_array($kind, self::FOLDED, true) && $this->status !== $kind->value;
            $isOpen = ! $folds || in_array($kind->value, $this->opened, true);

            $groups[] = [
                'status' => $status,
                'count' => (int) $count,
                'folds' => $folds,
                'issues' => $isOpen ? $this->issues($project)->whereBelongsTo($status)
                    ->select(['id', 'project_id', 'number', 'title', 'status_id', 'domain_id', 'is_ready'])
                    ->with(['project:id,prefix', 'status', 'domain', 'labels'])
                    ->orderByDesc('number')
                    ->when(! in_array($kind->value, $this->whole, true), fn (Builder $issues) => $issues->limit(self::SHOWN))
                    ->get() : null,
            ];
        }

        return $groups;
    }

    /**
     * The project's issues that pass the filters.
     *
     * @return Builder<Issue>
     */
    private function issues(Project $project): Builder
    {
        return Issue::query()->whereBelongsTo($project)
            ->when($this->status !== '', fn (Builder $issues) => $issues->whereRelation('status', 'kind', $this->status))
            ->when($this->label !== '', fn (Builder $issues) => $issues->whereRelation('labels', 'public_id', $this->label))
            ->when($this->domain !== '', fn (Builder $issues) => $issues->whereRelation('domain', 'public_id', $this->domain))
            ->when($this->ready !== '', fn (Builder $issues) => $issues->where('is_ready', $this->ready === 'yes'));
    }
}
