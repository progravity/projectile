<?php

namespace App\Models\Concerns;

use App\Contracts\Author;
use App\Support\CurrentAuthor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * For a record with an author. It keeps the model an integration was when it
 * wrote the record, as the integration may be another model later.
 */
trait HasByline
{
    protected static function bootHasByline(): void
    {
        static::creating(function (self $record): void {
            $record->stampAuthorModel();
        });
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Who wrote it, such as "My Claude · Fable 5.2".
     */
    public function byline(): ?string
    {
        $author = $this->getRelationValue('author');

        return $author instanceof Author
            ? implode(' · ', array_filter([$author->authorName(), $this->getAttribute('author_model')]))
            : null;
    }

    /**
     * Note the model of the author it has now.
     */
    public function stampAuthorModel(): void
    {
        $this->setAttribute('author_model', app(CurrentAuthor::class)->modelOf($this->getRelationValue('author')));
    }
}
