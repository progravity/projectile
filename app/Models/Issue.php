<?php

namespace App\Models;

use App\Enums\RunOutcome;
use App\Enums\StatusKind;
use App\Models\Concerns\HasByline;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonImmutable;
use Database\Factories\IssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;
use LogicException;

/**
 * Known outside the application by its identifier, such as CB-24, or by its
 * public ID.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property string|null $imported_from Where it was imported from, if it was.
 * @property int $project_id
 * @property int $number
 * @property string $title
 * @property string|null $description
 * @property string|null $agent_notes
 * @property int $status_id
 * @property int|null $domain_id
 * @property bool $is_ready
 * @property string|null $author_model
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Account $account
 * @property-read Project $project
 * @property-read Status $status
 * @property-read Domain|null $domain
 * @property-read EpicIssue|null $epicIssue
 * @property-read RunEntry|null $latestRunEntry
 * @property-read FollowUp|null $madeFromFollowUp
 */
#[Fillable(['title', 'description', 'agent_notes', 'is_ready'])]
class Issue extends Model
{
    /** @use HasFactory<IssueFactory> */
    use HasByline, HasFactory, HasPublicId, RecordsChanges;

    public function publicIdPrefix(): string
    {
        return 'issue';
    }

    protected static function booted(): void
    {
        static::deleting(function (): void {
            throw new LogicException('An issue is canceled, never deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_ready' => 'boolean'];
    }

    public function identifier(): string
    {
        return "{$this->project->prefix}-{$this->number}";
    }

    /**
     * Whether another issue that needs this one can go ahead: it is done, or
     * it only waits for a review and its latest run entry says the checks passed.
     */
    public function isFinished(): bool
    {
        return match ($this->status->kind) {
            StatusKind::Done => true,
            StatusKind::InReview => $this->latestRunEntry?->checks_passed === true,
            default => false,
        };
    }

    public function isDone(): bool
    {
        return $this->status->kind === StatusKind::Done;
    }

    public function isCanceled(): bool
    {
        return $this->status->kind === StatusKind::Canceled;
    }

    public function isInReview(): bool
    {
        return $this->status->kind === StatusKind::InReview;
    }

    public function isInProgress(): bool
    {
        return $this->status->kind === StatusKind::InProgress;
    }

    /**
     * Whether work on it has yet to start.
     */
    public function isToCome(): bool
    {
        return in_array($this->status->kind, [StatusKind::Backlog, StatusKind::Todo], true);
    }

    /**
     * The question it waits in review with, or null if there is none.
     */
    public function question(): ?string
    {
        return $this->isInReview() ? $this->latestRunEntry?->question : null;
    }

    /**
     * How the latest run left it unfinished, with the run's note, or null if
     * it is not in progress or no run gave up on it.
     */
    public function setback(): ?string
    {
        $entry = $this->isInProgress() ? $this->latestRunEntry : null;

        if ($entry === null || ! in_array($entry->outcome, [RunOutcome::SetAside, RunOutcome::Stopped], true)) {
            return null;
        }

        return $entry->note === null ? $entry->outcome->label() : "{$entry->outcome->label()}: {$entry->note}";
    }

    /**
     * The issues it needs that are not finished.
     *
     * @return Collection<int, Issue>
     */
    public function unfinishedNeeds(): Collection
    {
        return $this->needs->reject(fn (Issue $needed): bool => $needed->isFinished())->values();
    }

    /**
     * Why Claude Code could not work on it now, or null if it could.
     */
    public function obstacle(): ?string
    {
        if (! $this->is_ready) {
            return __(':issue is not marked ready for Claude Code', ['issue' => $this->identifier()]);
        }

        $needs = $this->unfinishedNeeds();

        if ($needs->isEmpty()) {
            return null;
        }

        return __(':issue needs :needs finished first', [
            'issue' => $this->identifier(),
            'needs' => $needs->map(fn (Issue $needed): string => $needed->identifier())->join(', ', __(' and ')),
        ]);
    }

    /**
     * Whether a run could start it now.
     */
    public function canStart(): bool
    {
        return $this->status->kind === StatusKind::Todo && $this->obstacle() === null;
    }

    /**
     * Whether it is held up by an issue it needs. One that is finished or
     * canceled has nothing left to wait for.
     */
    public function isWaiting(): bool
    {
        return ! $this->isFinished() && ! $this->isCanceled() && $this->unfinishedNeeds()->isNotEmpty();
    }

    /**
     * What holds it up, in a few words, or null if nothing does.
     */
    public function waitsOn(): ?string
    {
        if ($this->isInProgress()) {
            return $this->setback();
        }

        if ($this->isWaiting()) {
            return __('Waiting on :issues', ['issues' => $this->unfinishedNeeds()->map->identifier()->join(', ', __(' and '))]);
        }

        if ($this->canStart()) {
            return null;
        }

        return __('Not ready yet');
    }

    /**
     * Limit the query to the issue with this identifier or public ID. The query
     * must already be limited to an account, since prefixes repeat across accounts.
     *
     * @param  Builder<Issue>  $query
     */
    #[Scope]
    protected function identifiedBy(Builder $query, string $identifier): void
    {
        if (str_contains($identifier, '_')) {
            $query->where('public_id', $identifier);

            return;
        }

        if (preg_match('/\A([A-Z]{2,5})-([1-9][0-9]{0,8})\z/', Str::upper($identifier), $parts) !== 1) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('number', (int) $parts[2])
            ->whereHas('project', fn (Builder $project) => $project->where('prefix', $parts[1]));
    }

    /**
     * Limit the query to issues that wait on a person: those in review, those
     * labeled Manual that are not over, and those labeled Found still in the
     * backlog.
     *
     * @param  Builder<Issue>  $query
     */
    #[Scope]
    protected function waitingOnYou(Builder $query): void
    {
        $query->where(fn (Builder $issues) => $issues
            ->whereRelation('status', 'kind', StatusKind::InReview)
            ->orWhere(fn (Builder $manual) => $manual
                ->whereRelation('labels', 'name', Label::MANUAL)
                ->whereHas('status', fn (Builder $status) => $status->whereNotIn('kind', [StatusKind::Done, StatusKind::Canceled])))
            ->orWhere(fn (Builder $found) => $found
                ->whereRelation('labels', 'name', Label::FOUND)
                ->whereRelation('status', 'kind', StatusKind::Backlog)));
    }

    public function hasLabel(string $name): bool
    {
        return $this->labels->contains('name', $name);
    }

    protected function describeCreation(): string
    {
        return __('created the issue');
    }

    protected function describeChange(string $field, mixed $old, mixed $new): ?string
    {
        return match ($field) {
            'title' => $this->describeFromTo($field, $old, $new),
            'status_id' => $this->describeFromTo(
                $field,
                Status::query()->whereKey($old)->value('name'),
                Status::query()->whereKey($new)->value('name'),
            ),
            'domain_id' => $this->describeFromTo(
                $field,
                Domain::query()->whereKey($old)->value('name'),
                Domain::query()->whereKey($new)->value('name'),
            ),
            'is_ready' => $new ? __('marked it ready for Claude Code') : __('marked it not ready for Claude Code'),
            default => __('changed the :field', ['field' => $this->fieldName($field)]),
        };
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
     * @return BelongsTo<Status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    /**
     * @return BelongsTo<Domain, $this>
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    /**
     * @return BelongsToMany<Label, $this, AccountLink>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class)->using(AccountLink::class)->orderBy('labels.id');
    }

    /**
     * The issues this one needs finished first.
     *
     * @return BelongsToMany<Issue, $this, AccountLink>
     */
    public function needs(): BelongsToMany
    {
        return $this->belongsToMany(Issue::class, 'issue_need', 'issue_id', 'needed_issue_id')
            ->using(AccountLink::class)->orderBy('number');
    }

    /**
     * The issues that need this one finished first.
     *
     * @return BelongsToMany<Issue, $this, AccountLink>
     */
    public function neededBy(): BelongsToMany
    {
        return $this->belongsToMany(Issue::class, 'issue_need', 'needed_issue_id', 'issue_id')
            ->using(AccountLink::class)->orderBy('number');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->orderBy('id');
    }

    /**
     * Its place in its epic, if it is in one.
     *
     * @return HasOne<EpicIssue, $this>
     */
    public function epicIssue(): HasOne
    {
        return $this->hasOne(EpicIssue::class);
    }

    /**
     * What each run did on this issue, latest first.
     *
     * @return HasMany<RunEntry, $this>
     */
    public function runEntries(): HasMany
    {
        return $this->hasMany(RunEntry::class)->orderByDesc('id');
    }

    /**
     * The follow-up that was turned into it, if one was.
     *
     * @return HasOne<FollowUp, $this>
     */
    public function madeFromFollowUp(): HasOne
    {
        return $this->hasOne(FollowUp::class, 'became_issue_id');
    }

    /**
     * @return HasOne<RunEntry, $this>
     */
    public function latestRunEntry(): HasOne
    {
        return $this->hasOne(RunEntry::class)->latestOfMany();
    }
}
