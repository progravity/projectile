<?php

namespace App\Models;

use App\Enums\StatusKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An issue's place in its epic: a row in the run order, with a position, or
 * left out of the run, with a reason.
 *
 * @property int $id
 * @property int $account_id
 * @property int $epic_id
 * @property int $issue_id
 * @property int|null $milestone_id
 * @property int|null $position
 * @property string|null $delivers
 * @property string|null $left_out_reason
 * @property-read Epic $epic
 * @property-read Issue $issue
 * @property-read Milestone|null $milestone
 */
#[Fillable(['delivers'])]
class EpicIssue extends Model
{
    /**
     * What to load before asking how rows stand.
     */
    public const array STANDING = [
        'issue:id,project_id,number,title,status_id,is_ready',
        'issue.project:id,prefix',
        'issue.status',
        'issue.latestRunEntry:id,issue_id,checks_passed',
        'issue.needs:id,project_id,number,status_id',
        'issue.needs.project:id,prefix',
        'issue.needs.status',
        'issue.needs.latestRunEntry:id,issue_id,checks_passed',
    ];

    /**
     * The issues this row needs that are not finished.
     *
     * @return Collection<int, Issue>
     */
    public function unfinishedNeeds(): Collection
    {
        return $this->issue->unfinishedNeeds();
    }

    /**
     * Whether the row is held up by an issue it needs. One that is finished or
     * canceled has nothing left to wait for.
     */
    public function isWaiting(): bool
    {
        return ! $this->issue->isFinished()
            && $this->issue->status->kind !== StatusKind::Canceled
            && $this->unfinishedNeeds()->isNotEmpty();
    }

    /**
     * Why a run could not start on the row's issue now, or null if it could.
     */
    public function obstacle(): ?string
    {
        if ($this->issue->status->kind === StatusKind::Todo) {
            return $this->issue->obstacle();
        }

        return __(':issue is in :status', [
            'issue' => $this->issue->identifier(), 'status' => $this->issue->status->name,
        ]);
    }

    /**
     * What the row waits on, in a few words for a list of what is next, or
     * null if it is ready.
     */
    public function waitsOn(): ?string
    {
        if ($this->issue->status->kind === StatusKind::InReview) {
            return __('Waiting on your answer');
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
     * Whether a run could start on the row's issue now.
     */
    public function canStart(): bool
    {
        return $this->obstacle() === null;
    }

    /**
     * @return BelongsTo<Epic, $this>
     */
    public function epic(): BelongsTo
    {
        return $this->belongsTo(Epic::class);
    }

    /**
     * @return BelongsTo<Issue, $this>
     */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    /**
     * @return BelongsTo<Milestone, $this>
     */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }
}
