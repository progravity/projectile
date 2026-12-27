<?php

namespace App\Models;

use App\Models\Concerns\HasByline;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonImmutable;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * Belongs to a project, or to the whole account when it has none.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property string|null $imported_from Where it was imported from, if it was.
 * @property int|null $project_id
 * @property string $title
 * @property string|null $body
 * @property bool $is_featured Shown on its project's home page.
 * @property string|null $author_model
 * @property CarbonImmutable $updated_at
 * @property-read Project|null $project
 */
#[Fillable(['title', 'body'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasByline, HasFactory, HasPublicId, RecordsChanges;

    public function publicIdPrefix(): string
    {
        return 'doc';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_featured' => 'boolean'];
    }

    protected function describeCreation(): string
    {
        return __('created the document');
    }

    protected function describeChange(string $field, mixed $old, mixed $new): string
    {
        return match ($field) {
            'title' => $this->describeFromTo($field, $old, $new),
            'is_featured' => $new ? __('featured it on the project’s home page') : __('took it off the project’s home page'),
            default => __('changed the :field', ['field' => $field]),
        };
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
}
