<?php

namespace App\Models;

use App\Enums\StatusKind;
use Carbon\CarbonImmutable;
use Database\Factories\IssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use LogicException;

/**
 * Known outside the application by its identifier, such as CB-24.
 *
 * @property int $id
 * @property int $account_id
 * @property int $project_id
 * @property int $number
 * @property string $title
 * @property string|null $description
 * @property string|null $agent_notes
 * @property int $status_id
 * @property int|null $domain_id
 * @property bool $is_ready
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Account $account
 * @property-read Project $project
 * @property-read Status $status
 * @property-read Domain|null $domain
 * @property-read EpicIssue|null $epicIssue
 * @property-read RunEntry|null $latestRunEntry
 */
#[Fillable(['title', 'description', 'agent_notes', 'is_ready'])]
class Issue extends Model
{
    /** @use HasFactory<IssueFactory> */
    use HasFactory;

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

    /**
     * Limit the query to the issue with this identifier. The query must
     * already be limited to an account, since prefixes repeat across accounts.
     *
     * @param  Builder<Issue>  $query
     */
    #[Scope]
    protected function identifiedBy(Builder $query, string $identifier): void
    {
        if (preg_match('/\A([A-Z]{2,5})-([1-9][0-9]{0,8})\z/', Str::upper($identifier), $parts) !== 1) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('number', (int) $parts[2])
            ->whereHas('project', fn (Builder $project) => $project->where('prefix', $parts[1]));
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
     * @return MorphTo<Model, $this>
     */
    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsToMany<Label, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class)->orderBy('labels.id');
    }

    /**
     * The issues this one needs finished first.
     *
     * @return BelongsToMany<Issue, $this>
     */
    public function needs(): BelongsToMany
    {
        return $this->belongsToMany(Issue::class, 'issue_needs', 'issue_id', 'needed_issue_id')->orderBy('number');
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
     * @return HasOne<RunEntry, $this>
     */
    public function latestRunEntry(): HasOne
    {
        return $this->hasOne(RunEntry::class)->latestOfMany();
    }
}
