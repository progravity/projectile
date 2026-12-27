<?php

namespace App\Models;

use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int $account_id
 * @property int $issue_id
 * @property string $body
 * @property CarbonImmutable $created_at
 */
#[Fillable(['body'])]
class Comment extends Model
{
    use RecordsChanges;

    protected function changeSubject(): Model
    {
        return Issue::query()->whereKey($this->issue_id)->sole();
    }

    protected function describeCreation(): string
    {
        return __('added a comment');
    }

    /**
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
}
