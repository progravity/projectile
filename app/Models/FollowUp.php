<?php

namespace App\Models;

use App\Models\Concerns\HasByline;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonImmutable;
use Database\Factories\FollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * Something left for a person to decide or do. It is open until it is closed,
 * as handled or by becoming an issue.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property int $project_id
 * @property int|null $run_id The run it came from.
 * @property int|null $issue_id The issue it came from.
 * @property int|null $became_issue_id The issue it was turned into.
 * @property string|null $author_model
 * @property string $text
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable $created_at
 * @property-read Project $project
 * @property-read Run|null $run
 * @property-read Issue|null $issue
 * @property-read Issue|null $becameIssue
 */
#[Fillable(['text'])]
class FollowUp extends Model
{
    /** @use HasFactory<FollowUpFactory> */
    use HasByline, HasFactory, HasPublicId, RecordsChanges;

    public function publicIdPrefix(): string
    {
        return 'follow';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /**
     * @param  Builder<FollowUp>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('closed_at');
    }

    protected function changeSubject(): Model
    {
        return Project::query()->whereKey($this->project_id)->sole();
    }

    protected function describeCreation(): string
    {
        return __('added the follow-up “:text”', ['text' => $this->shortText()]);
    }

    protected function describeChange(string $field, mixed $old, mixed $new): string
    {
        return $this->became_issue_id === null
            ? __('closed the follow-up “:text” as handled', ['text' => $this->shortText()])
            : __('turned the follow-up “:text” into :issue', [
                'text' => $this->shortText(),
                'issue' => Issue::query()->whereKey($this->became_issue_id)->sole()->identifier(),
            ]);
    }

    /**
     * @return list<string>
     */
    protected function unrecordedFields(): array
    {
        return ['became_issue_id'];
    }

    private function shortText(): string
    {
        return Str::limit(Str::squish($this->text), 80);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Run, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(Run::class);
    }

    /**
     * @return BelongsTo<Issue, $this>
     */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    /**
     * @return BelongsTo<Issue, $this>
     */
    public function becameIssue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'became_issue_id');
    }
}
