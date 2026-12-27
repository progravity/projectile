<?php

namespace App\Models;

use Database\Factories\LabelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property string|null $imported_from Where it was imported from, if it was.
 * @property string $name
 * @property string|null $group
 */
#[Fillable(['name', 'group'])]
class Label extends Model
{
    /** @use HasFactory<LabelFactory> */
    use HasFactory, HasPublicId;

    /**
     * Labels every account has that mean something to the application.
     */
    public const string FOUND = 'Found';

    public const string MANUAL = 'Manual';

    public function publicIdPrefix(): string
    {
        return 'label';
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
