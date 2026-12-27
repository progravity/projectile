<?php

namespace App\Models;

use App\Enums\EpicStatus;
use App\Enums\StatusKind;
use App\Enums\WorkflowFact;
use App\Models\Concerns\RecordsChanges;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * Known outside the application by its prefix, which is unique in the account,
 * or by its public ID.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property string|null $imported_from Where it was imported from, if it was.
 * @property string $name
 * @property string $prefix
 * @property string|null $description
 * @property array<string, string>|null $workflow_facts Those that differ from the account's.
 * @property-read Account $account
 * @property-read PickUpList|null $pickUpList
 * @property-read PickUpStep|null $nextStep
 * @property-read Collection<int, PickUpStep> $pickUpSteps
 */
#[Fillable(['name', 'prefix', 'description'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, HasPublicId, RecordsChanges;

    public function publicIdPrefix(): string
    {
        return 'project';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['workflow_facts' => 'array'];
    }

    /**
     * @return list<string>
     */
    protected function unrecordedFields(): array
    {
        return ['workflow_facts'];
    }

    /**
     * Limit the query to the project with this prefix or public ID. The query
     * must already be limited to an account, since prefixes repeat across accounts.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function identifiedBy(Builder $query, string $identifier): void
    {
        str_contains($identifier, '_')
            ? $query->where('public_id', $identifier)
            : $query->where('prefix', Str::upper($identifier));
    }

    /**
     * The facts about its workflow that apply: its own, and the account's for
     * the rest.
     *
     * @return array<string, string>
     */
    public function workflowFacts(): array
    {
        $facts = [...$this->account->workflow_facts ?? [], ...$this->workflow_facts ?? []];

        return array_filter(
            array_merge(array_fill_keys(array_column(WorkflowFact::cases(), 'value'), null), $facts),
            fn (?string $fact): bool => $fact !== null,
        );
    }

    /**
     * The next issues to work: those not started, from the run orders of the
     * epics in progress, oldest epic first.
     *
     * @return Collection<int, EpicIssue>
     */
    public function nextUp(int $count = 5): Collection
    {
        return EpicIssue::query()
            ->select('epic_issues.*')
            ->join('epics', 'epics.id', '=', 'epic_issues.epic_id')
            ->where('epics.project_id', $this->id)
            ->where('epics.status', EpicStatus::InProgress)
            ->whereNotNull('epic_issues.position')
            ->whereHas('issue.status', fn (Builder $status) => $status->whereIn('kind', [StatusKind::Backlog, StatusKind::Todo]))
            ->with([...EpicIssue::STANDING, 'epic'])
            ->orderBy('epics.id')->orderBy('epic_issues.position')
            ->limit($count)->get();
    }

    protected function describeCreation(): string
    {
        return __('created the project');
    }

    protected function describeChange(string $field, mixed $old, mixed $new): string
    {
        return $field === 'description' ? __('changed the description') : $this->describeFromTo($field, $old, $new);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return HasMany<Domain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class)->orderBy('name')->orderBy('id');
    }

    /**
     * @return HasMany<Issue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasMany<Epic, $this>
     */
    public function epics(): HasMany
    {
        return $this->hasMany(Epic::class);
    }

    /**
     * @return HasMany<Run, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(Run::class);
    }

    /**
     * @return HasMany<FollowUp, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    /**
     * Who last wrote its Pick up here, if anyone has.
     *
     * @return HasOne<PickUpList, $this>
     */
    public function pickUpList(): HasOne
    {
        return $this->hasOne(PickUpList::class);
    }

    /**
     * The steps of its Pick up here, in order.
     *
     * @return HasMany<PickUpStep, $this>
     */
    public function pickUpSteps(): HasMany
    {
        return $this->hasMany(PickUpStep::class)->orderBy('position');
    }

    /**
     * The first step of its Pick up here that is not done.
     *
     * @return HasOne<PickUpStep, $this>
     */
    public function nextStep(): HasOne
    {
        return $this->hasOne(PickUpStep::class)
            ->ofMany(['position' => 'min'], fn (Builder $steps) => $steps->where('is_done', false));
    }
}
