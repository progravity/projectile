<?php

namespace App\Models;

use App\Enums\RunOutcome;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a run did on one issue. It has no outcome until the run is done with it.
 *
 * @property int $id
 * @property int $account_id
 * @property int $run_id
 * @property int $issue_id
 * @property RunOutcome|null $outcome
 * @property string|null $commit
 * @property bool|null $checks_passed
 * @property string|null $question
 * @property string|null $note
 * @property string|null $deviations
 * @property string|null $noticed
 * @property string|null $deploy_notes
 * @property string|null $draft_copy
 * @property CarbonImmutable $created_at
 * @property-read Run $run
 * @property-read Issue $issue
 */
#[Fillable(['commit', 'checks_passed', 'question', 'note', 'deviations', 'noticed', 'deploy_notes', 'draft_copy'])]
class RunEntry extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['outcome' => RunOutcome::class, 'checks_passed' => 'boolean'];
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
}
