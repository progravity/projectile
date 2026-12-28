<?php

namespace App\Models;

use App\Enums\EpicHealth;
use App\Enums\EpicStatus;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use App\Models\Concerns\HasByline;
use App\Models\Concerns\RecordsChanges;
use App\Support\Progress;
use Database\Factories\EpicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property string|null $imported_from Where it was imported from, if it was.
 * @property int $project_id
 * @property string $name
 * @property string $slug
 * @property string $summary
 * @property EpicStatus $status
 * @property string|null $outcome
 * @property string|null $done_means
 * @property string|null $not_included
 * @property string|null $after_run
 * @property string|null $repository
 * @property string|null $branch
 * @property string|null $commit_message_form
 * @property int|null $time_cap_hours
 * @property string|null $author_model
 * @property-read Account $account
 * @property-read Project $project
 * @property-read Run|null $latestRun
 * @property-read Collection<int, EpicIssue> $runOrder
 * @property-read Collection<int, EpicIssue> $leftOut
 */
#[Fillable([
    'name', 'summary', 'outcome', 'done_means', 'not_included', 'after_run',
    'repository', 'branch', 'commit_message_form', 'time_cap_hours',
])]
class Epic extends Model
{
    /** @use HasFactory<EpicFactory> */
    use HasByline, HasFactory, HasPublicId, RecordsChanges;

    /**
     * What to load before asking for the health of several epics.
     */
    public const array HEALTH = ['latestRun:id,epic_id,result,left_rows_waiting', 'latestRun.entries:id,run_id,outcome'];

    /**
     * What to load before asking for the health and progress of several epics.
     */
    public const array PROGRESS = [
        'runOrder.issue:id,status_id', 'runOrder.issue.status',
        ...self::HEALTH,
    ];

    public function publicIdPrefix(): string
    {
        return 'epic';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => EpicStatus::class, 'time_cap_hours' => 'integer'];
    }

    /**
     * The first issue in the run order that a run could start now.
     */
    public function nextIssue(): ?Issue
    {
        return $this->standing()->first(fn (EpicIssue $row): bool => $row->canStart())?->issue;
    }

    /**
     * What to say when there is no next issue: that all is finished, or what is
     * left, grouped by why a run cannot start on it.
     */
    public function whatIsLeft(): string
    {
        if ($this->runOrder->isEmpty()) {
            return __('The run order is empty.');
        }

        $left = $this->standing()
            ->reject(fn (EpicIssue $row): bool => $row->issue->isDone() || $row->issue->isCanceled())
            ->toBase()
            ->groupBy(fn (EpicIssue $row): string => match (true) {
                $row->issue->isInReview() => 'review',
                $row->issue->isInProgress() => 'progress',
                $row->isWaiting() => 'waiting',
                default => 'unready',
            })
            ->map->map(fn (EpicIssue $row): string => $row->issue->identifier())->map->join(', ');

        if ($left->isEmpty()) {
            return __('Every issue in the run order is finished.');
        }

        return collect([
            'review' => __('Waiting for review: :issues.', ['issues' => $left->get('review')]),
            'progress' => __('In progress: :issues.', ['issues' => $left->get('progress')]),
            'unready' => __('Not ready: :issues.', ['issues' => $left->get('unready')]),
            'waiting' => __('Waiting on another issue: :issues.', ['issues' => $left->get('waiting')]),
        ])->intersectByKeys($left)->prepend(__('Nothing is left to run.'))->join(' ');
    }

    /**
     * Why a run cannot start its next entry: what holds up each row that is
     * not finished.
     */
    public function whyNoneIsNext(): string
    {
        $obstacles = $this->standing()
            ->reject(fn (EpicIssue $row): bool => $row->issue->isFinished())
            ->map(fn (EpicIssue $row): ?string => $row->obstacle())->filter();

        return match (true) {
            $this->runOrder->isEmpty() => __('The run order is empty.'),
            $obstacles->isEmpty() => __('Every issue in the run order is finished.'),
            default => __('No issue in the run order can start: :obstacles.', ['obstacles' => $obstacles->join('; ')]),
        };
    }

    /**
     * The run order with everything needed to say how each row stands.
     *
     * @return Collection<int, EpicIssue>
     */
    public function standing(): Collection
    {
        return $this->runOrder->loadMissing(EpicIssue::STANDING);
    }

    /**
     * The rows in progress, then the next issue, then the first of the others
     * that are still to come. What is in review waits on a person instead.
     *
     * @return Collection<int, EpicIssue>
     */
    public function upNext(int $toCome = 4): Collection
    {
        $next = $this->nextIssue();
        [$following, $rest] = $this->standing()
            ->filter(fn (EpicIssue $row): bool => $row->issue->isToCome())
            ->partition(fn (EpicIssue $row): bool => $next?->is($row->issue) === true);

        return $this->standing()->filter(fn (EpicIssue $row): bool => $row->issue->isInProgress())
            ->concat($following->concat($rest)->take($toCome))->values();
    }

    /**
     * How far along the run order is.
     */
    public function progress(): Progress
    {
        return Progress::of($this->runOrder->loadMissing(['issue:id,project_id,number,title,status_id,is_ready', 'issue.status']));
    }

    /**
     * How the latest run went, or null before the first one. While a run is
     * still going, an issue it has not finished with does not count against it.
     */
    public function health(): ?EpicHealth
    {
        $run = $this->latestRun;

        if ($run === null) {
            return null;
        }

        if ($run->result === RunResult::Stopped) {
            return EpicHealth::OffTrack;
        }

        $unclosed = $run->entries->contains(fn (RunEntry $entry): bool => $entry->outcome === null
            ? $run->result !== RunResult::Running
            : $entry->outcome !== RunOutcome::Closed);

        return $unclosed || $run->left_rows_waiting ? EpicHealth::AtRisk : EpicHealth::OnTrack;
    }

    /**
     * What it is called in a tool, such as CB/online-booking.
     */
    public function reference(): string
    {
        return "{$this->project->prefix}/{$this->slug}";
    }

    protected function describeCreation(): string
    {
        return __('created the epic');
    }

    protected function describeChange(string $field, mixed $old, mixed $new): ?string
    {
        return in_array($field, ['outcome', 'done_means', 'not_included', 'after_run'], true)
            ? __('changed “:part”', ['part' => match ($field) {
                'outcome' => __('Outcome'),
                'done_means' => __('What done means'),
                'not_included' => __('Not included'),
                default => __('After the run'),
            }])
            : $this->describeFromTo($field, $old, $new);
    }

    /**
     * @return list<string>
     */
    protected function unrecordedFields(): array
    {
        return ['slug'];
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany<Milestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('id');
    }

    /**
     * Every issue in the epic, in the run order or left out of it.
     *
     * @return HasMany<EpicIssue, $this>
     */
    public function epicIssues(): HasMany
    {
        return $this->hasMany(EpicIssue::class);
    }

    /**
     * @return HasMany<EpicIssue, $this>
     */
    public function runOrder(): HasMany
    {
        return $this->epicIssues()->whereNotNull('position')->orderBy('position');
    }

    /**
     * @return HasMany<EpicIssue, $this>
     */
    public function leftOut(): HasMany
    {
        return $this->epicIssues()->whereNull('position')->orderBy('id');
    }

    /**
     * @return HasMany<Run, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(Run::class)->orderByDesc('id');
    }

    /**
     * @return HasOne<Run, $this>
     */
    public function latestRun(): HasOne
    {
        return $this->hasOne(Run::class)->latestOfMany();
    }
}
