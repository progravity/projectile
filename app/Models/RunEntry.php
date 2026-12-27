<?php

namespace App\Models;

use App\Enums\RunOutcome;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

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
    use RecordsChanges;

    private const array OUTCOME_FACTS = ['commit', 'checks_passed', 'question', 'note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['outcome' => RunOutcome::class, 'checks_passed' => 'boolean'];
    }

    protected function changeSubject(): Model
    {
        return Run::query()->whereKey($this->run_id)->sole();
    }

    protected function describeCreation(): string
    {
        return __('started :issue', ['issue' => $this->issueIdentifier()]);
    }

    protected function describeChange(string $field, mixed $old, mixed $new): string
    {
        return $field === 'outcome'
            ? __('ended :issue as :outcome', ['issue' => $this->issueIdentifier(), 'outcome' => $this->outcome?->label()])
            : __('changed “:part” for :issue', ['part' => Str::ucfirst($this->fieldName($field)), 'issue' => $this->issueIdentifier()]);
    }

    /**
     * What is recorded with an outcome is part of it.
     *
     * @return list<string>
     */
    protected function unrecordedFields(): array
    {
        return $this->wasChanged('outcome') ? self::OUTCOME_FACTS : [];
    }

    private function issueIdentifier(): string
    {
        return Issue::query()->whereKey($this->issue_id)->sole()->identifier();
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
