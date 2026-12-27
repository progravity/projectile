<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * Belongs to a project, or to the whole account when it has none.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property int|null $project_id
 * @property string $title
 * @property string|null $body
 * @property CarbonImmutable $updated_at
 * @property-read Project|null $project
 */
#[Fillable(['title', 'body'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, HasPublicId;

    public function publicIdPrefix(): string
    {
        return 'doc';
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function author(): MorphTo
    {
        return $this->morphTo();
    }
}
