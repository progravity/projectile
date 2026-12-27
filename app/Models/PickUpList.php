<?php

namespace App\Models;

use App\Models\Concerns\HasByline;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who last wrote a project's Pick up here, and when. Its steps belong to the
 * project.
 *
 * @property int $id
 * @property int $account_id
 * @property int $project_id
 * @property string|null $author_model
 * @property CarbonImmutable $written_at
 */
class PickUpList extends Model
{
    use HasByline;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['written_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
