<?php

namespace App\Models;

use App\Enums\StatusKind;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $account_id
 * @property StatusKind $kind
 * @property string $name
 */
#[Fillable(['kind', 'name'])]
class Status extends Model
{
    use RecordsChanges;

    protected static function booted(): void
    {
        static::updating(function (Status $status): void {
            if ($status->isDirty('kind')) {
                throw new LogicException('The kind of a status cannot be changed.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('A status cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => StatusKind::class];
    }

    protected function changeSubject(): Model
    {
        return Account::query()->whereKey($this->account_id)->sole();
    }

    protected function describeChange(string $field, mixed $old, mixed $new): string
    {
        return __('renamed the status “:old” to “:new”', ['old' => $old, 'new' => $new]);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
