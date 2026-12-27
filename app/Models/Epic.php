<?php

namespace App\Models;

use App\Enums\EpicHealth;
use App\Enums\EpicStatus;
use App\Enums\RunOutcome;
use App\Enums\RunResult;
use Database\Factories\EpicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * @property int $id
 * @property string $public_id
 * @property int $account_id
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
    use HasFactory, HasPublicId;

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
     * The run order with everything needed to say how each row stands.
     *
     * @return Collection<int, EpicIssue>
     */
    public function standing(): Collection
    {
        return $this->runOrder->loadMissing(EpicIssue::STANDING);
    }

    /**
     * How many issues in the run order are finished.
     */
    public function finishedCount(): int
    {
        return $this->runOrder
            ->loadMissing(['issue:id,project_id,number,title,status_id,is_ready', 'issue.status', 'issue.latestRunEntry:id,issue_id,checks_passed'])
            ->filter(fn (EpicIssue $row): bool => $row->issue->isFinished())->count();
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
     * @return MorphTo<Model, $this>
     */
    public function author(): MorphTo
    {
        return $this->morphTo();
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
