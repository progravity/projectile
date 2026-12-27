<?php

namespace App\Models;

use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * An optional named part of an epic, used to group its issues.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property string|null $imported_from Where it was imported from, if it was.
 * @property int $epic_id
 * @property string $name
 * @property string|null $description Markdown.
 */
#[Fillable(['name', 'description'])]
class Milestone extends Model
{
    use HasPublicId, RecordsChanges;

    public function publicIdPrefix(): string
    {
        return 'mile';
    }

    protected function changeSubject(): Model
    {
        return Epic::query()->whereKey($this->epic_id)->sole();
    }

    protected function describeCreation(): string
    {
        return __('added the milestone “:name”', ['name' => $this->name]);
    }

    protected function describeChange(string $field, mixed $old, mixed $new): string
    {
        if ($field === 'description') {
            return __('changed the description of the milestone “:name”', ['name' => $this->name]);
        }

        return __('renamed the milestone “:old” to “:new”', ['old' => $old, 'new' => $new]);
    }

    protected function describeDeletion(): string
    {
        return __('removed the milestone “:name”', ['name' => $this->name]);
    }

    /**
     * @return BelongsTo<Epic, $this>
     */
    public function epic(): BelongsTo
    {
        return $this->belongsTo(Epic::class);
    }
}
