<?php

namespace App\Models;

use App\Enums\StatusKind;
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

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
