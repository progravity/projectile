<?php

namespace App\Models\Concerns;

use App\Models\Change;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

/**
 * Writes a line of history whenever the model is created, changed or deleted,
 * whichever page or tool it came from. A change that touches no column of the
 * model, such as one to its labels, is recorded by the action that makes it.
 */
trait RecordsChanges
{
    protected static function bootRecordsChanges(): void
    {
        static::created(function (self $model): void {
            $author = array_key_exists('author_id', $model->getAttributes()) ? $model->getAttribute('author') : null;

            $model->recordChange($model->describeCreation(), $author instanceof Model ? $author : null);
        });

        static::updated(function (self $model): void {
            foreach (array_diff(array_keys($model->getChanges()), ['updated_at', ...$model->unrecordedFields()]) as $field) {
                $model->recordChange($model->describeChange($field, $model->getOriginal($field), $model->getAttribute($field)));
            }
        });

        static::deleted(function (self $model): void {
            $model->recordChange($model->describeDeletion());
        });
    }

    /**
     * Its history, latest first.
     *
     * @return MorphMany<Change, $this>
     */
    public function history(): MorphMany
    {
        return $this->morphMany(Change::class, 'subject')->orderByDesc('id');
    }

    /**
     * The record whose history a change to this one belongs in.
     */
    protected function changeSubject(): Model
    {
        return $this;
    }

    /**
     * What creating it is called, or null to leave it out.
     */
    protected function describeCreation(): ?string
    {
        return null;
    }

    protected function describeDeletion(): ?string
    {
        return null;
    }

    /**
     * What changing a field is called, or null to leave it out.
     */
    protected function describeChange(string $field, mixed $old, mixed $new): ?string
    {
        return __('changed the :field', ['field' => $this->fieldName($field)]);
    }

    /**
     * Fields that only follow from another change.
     *
     * @return list<string>
     */
    protected function unrecordedFields(): array
    {
        return [];
    }

    /**
     * A change to a short field, with its old and new values.
     */
    protected function describeFromTo(string $field, mixed $old, mixed $new): string
    {
        $words = ['field' => $this->fieldName($field), 'old' => $this->valueName($old), 'new' => $this->valueName($new)];

        return match (true) {
            $new === null => __('cleared the :field, which was “:old”', $words),
            $old === null => __('set the :field to “:new”', $words),
            default => __('changed the :field from “:old” to “:new”', $words),
        };
    }

    private function fieldName(string $field): string
    {
        return Str::of($field)->beforeLast('_id')->replace('_', ' ')->toString();
    }

    private function valueName(mixed $value): string
    {
        return match (true) {
            $value instanceof BackedEnum && method_exists($value, 'label') => $value->label(),
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    private function recordChange(?string $what, ?Model $author = null): void
    {
        if ($what !== null) {
            Change::record($this->changeSubject(), $what, $author);
        }
    }
}
