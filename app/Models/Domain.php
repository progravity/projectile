<?php

namespace App\Models;

use App\Models\Concerns\RecordsChanges;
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
 * @property string|null $imported_from Where it was imported from, if it was.
 * @property int $project_id
 * @property string $name
 */
#[Fillable(['name'])]
class Domain extends Model
{
    /** @use HasFactory<DomainFactory> */
    use HasFactory, HasPublicId, RecordsChanges;

    public function publicIdPrefix(): string
    {
        return 'domain';
    }

    protected function changeSubject(): Model
    {
        return Project::query()->whereKey($this->project_id)->sole();
    }

    protected function describeCreation(): string
    {
        return __('added the domain “:name”', ['name' => $this->name]);
    }

    protected function describeChange(string $field, mixed $old, mixed $new): string
    {
        return __('renamed the domain “:old” to “:new”', ['old' => $old, 'new' => $new]);
    }

    protected function describeDeletion(): string
    {
        return __('removed the domain “:name”', ['name' => $this->name]);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
