<?php

namespace App\Models;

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
 * @property int $epic_id
 * @property string $name
 */
#[Fillable(['name'])]
class Milestone extends Model
{
    use HasPublicId;

    public function publicIdPrefix(): string
    {
        return 'mile';
    }

    /**
     * @return BelongsTo<Epic, $this>
     */
    public function epic(): BelongsTo
    {
        return $this->belongsTo(Epic::class);
    }
}
