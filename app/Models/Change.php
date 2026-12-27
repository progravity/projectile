<?php

namespace App\Models;

use App\Support\CurrentAuthor;
use App\Support\RecordedChanges;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One line of history: who changed what, on what, and when.
 *
 * @property int $id
 * @property int $account_id
 * @property string $what What the author did, such as "changed the title".
 * @property CarbonImmutable $created_at
 */
class Change extends Model
{
    public const null UPDATED_AT = null;

    /**
     * Record a change to a subject, made by whoever is acting unless an
     * author is given.
     */
    public static function record(Model $subject, string $what, ?Model $author = null): self
    {
        $change = new self;
        $change->account_id = $subject instanceof Account ? $subject->id : $subject->getAttribute('account_id');
        $change->what = $what;
        $change->subject()->associate($subject);
        $change->author()->associate($author ?? app(CurrentAuthor::class)->get());
        $change->save();

        app(RecordedChanges::class)->add($what);

        return $change;
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
