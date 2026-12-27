<?php

namespace App\Models;

use App\Models\Concerns\RecordsChanges;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Known outside the application by its prefix, which is unique in the account.
 *
 * @property int $id
 * @property int $account_id
 * @property string $name
 * @property string $prefix
 * @property string|null $description
 * @property-read Account $account
 */
#[Fillable(['name', 'prefix', 'description'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, RecordsChanges;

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
}
