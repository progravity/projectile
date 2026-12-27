<?php

namespace App\Models;

use Database\Factories\DomainFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * An optional area of a project, used to sort its issues.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property int $project_id
 * @property string $name
 */
#[Fillable(['name'])]
class Domain extends Model
{
    /** @use HasFactory<DomainFactory> */
    use HasFactory, HasPublicId;

    public function publicIdPrefix(): string
    {
        return 'domain';
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
