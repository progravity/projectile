<?php

namespace App\Models;

use App\Contracts\Author;
use App\Enums\RunResult;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonImmutable;
use Database\Factories\RunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * One session of work, on an epic or on a single issue.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property int $project_id
 * @property int|null $epic_id
 * @property int|null $issue_id
 * @property string $model
 * @property string|null $effort
 * @property string|null $starting_commit
 * @property int|null $time_cap_hours
 * @property RunResult $result
 * @property bool $left_rows_waiting Whether the epic's run order had a waiting row when the run ended.
 * @property string|null $summary
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $ended_at
 * @property CarbonImmutable|null $pick_up_written_at When its integration last wrote Pick up here during it.
 * @property-read Account $account
 * @property-read Project $project
 * @property-read Model|null $author
 * @property-read Epic|null $epic
 * @property-read Issue|null $issue
 * @property-read Collection<int, RunEntry> $entries
 */
#[Fillable(['model', 'effort', 'starting_commit', 'time_cap_hours', 'summary'])]
class Run extends Model
{
    /** @use HasFactory<RunFactory> */
    use HasFactory, HasPublicId, RecordsChanges;

    public function publicIdPrefix(): string
    {
        return 'run';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'time_cap_hours' => 'integer',
            'result' => RunResult::class,
            'left_rows_waiting' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'pick_up_written_at' => 'datetime',
        ];
    }

    /**
     * Who ran it, such as "My Claude · Fable 5.2".
     */
    public function byline(): string
    {
        return $this->author instanceof Author ? "{$this->author->authorName()} · {$this->model}" : $this->model;
    }

    protected function describeCreation(): string
    {
        return __('started the run');
    }

    protected function describeChange(string $field, mixed $old, mixed $new): string
    {
        return match ($field) {
            'result' => __('ended the run as :result', ['result' => $this->result->label()]),
            'summary' => __('changed the summary'),
            default => $this->describeFromTo($field, $old, $new),
        };
    }

    /**
     * @return list<string>
     */
    protected function unrecordedFields(): array
    {
        return ['started_at', 'ended_at', 'pick_up_written_at', 'left_rows_waiting'];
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
     * @return BelongsTo<Epic, $this>
     */
    public function epic(): BelongsTo
    {
        return $this->belongsTo(Epic::class);
    }

    /**
     * The issue a run on a single issue works, not those of an epic's run.
     *
     * @return BelongsTo<Issue, $this>
     */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<RunEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(RunEntry::class)->orderBy('id');
    }
}
