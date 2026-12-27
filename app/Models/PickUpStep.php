<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * One step of a project's Pick up here. Its changes are recorded by the
 * actions that make them.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property int $project_id
 * @property int $position
 * @property string $text
 * @property string|null $command A command or prompt to copy.
 * @property bool $is_done
 * @property-read Project $project
 */
#[Fillable(['text', 'command', 'is_done'])]
class PickUpStep extends Model
{
    use HasPublicId;

    public function publicIdPrefix(): string
    {
        return 'step';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_done' => 'boolean'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
