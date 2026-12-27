<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\AccountObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use JamesGifford\Auth\Models\Account as BaseAccount;

/**
 * Published Account model. Extends the package base model; edit
 * the fillable fields and public ID prefix here. Relationships, soft deletes,
 * events, and other behavior are inherited from the base model.
 *
 * @property string|null $issue_template The starting text of a new issue.
 * @property list<string>|null $issue_headings The headings an issue needs before it can be marked ready.
 * @property array<string, string>|null $workflow_facts
 */
#[Fillable(['name', 'owner_id'])]
#[ObservedBy(AccountObserver::class)]
class Account extends BaseAccount
{
    public function publicIdPrefix(): string
    {
        return 'account';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['issue_headings' => 'array', 'workflow_facts' => 'array'];
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * The six statuses, in workflow order.
     *
     * @return HasMany<Status, $this>
     */
    public function statuses(): HasMany
    {
        return $this->hasMany(Status::class)->orderBy('id');
    }

    /**
     * @return HasMany<Label, $this>
     */
    public function labels(): HasMany
    {
        return $this->hasMany(Label::class)->orderBy('id');
    }

    /**
     * @return HasMany<Issue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    /**
     * Every document in the account, including those of its projects.
     *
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
     * @return HasMany<Integration, $this>
     */
    public function integrations(): HasMany
    {
        return $this->hasMany(Integration::class);
    }

    /**
     * @return HasMany<FollowUp, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }
}
