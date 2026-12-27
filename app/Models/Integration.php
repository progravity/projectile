<?php

namespace App\Models;

use App\Contracts\Author;
use App\Enums\IntegrationRole;
use App\Models\Concerns\RecordsChanges;
use Carbon\CarbonImmutable;
use Database\Factories\IntegrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JamesGifford\Auth\PublicId\Concerns\HasPublicId;

/**
 * A named AI connection to an account, and the author of what it writes. Any
 * number of apps can be connected as the same integration.
 *
 * @property int $id
 * @property string $public_id
 * @property int $account_id
 * @property string $name
 * @property IntegrationRole $role
 * @property string|null $model The model it always is, or null if it says so at the start of each run.
 * @property bool $is_active
 * @property CarbonImmutable|null $last_used_at
 * @property-read Account|null $account
 */
#[Fillable(['name', 'role', 'model', 'is_active'])]
class Integration extends Model implements Author
{
    /** @use HasFactory<IntegrationFactory> */
    use HasFactory, HasPublicId, RecordsChanges;

    /** @var array<string, mixed> */
    protected $attributes = ['role' => 'builder'];

    public function publicIdPrefix(): string
    {
        return 'integ';
    }

    public function isBuilder(): bool
    {
        return $this->role === IntegrationRole::Builder;
    }

    public function authorName(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['role' => IntegrationRole::class, 'is_active' => 'boolean', 'last_used_at' => 'datetime'];
    }

    protected function describeCreation(): string
    {
        return __('added the integration');
    }

    protected function describeChange(string $field, mixed $old, mixed $new): ?string
    {
        return match ($field) {
            'is_active' => $new ? __('switched it on') : __('switched it off'),
            default => $this->describeFromTo($field, $old, $new),
        };
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
