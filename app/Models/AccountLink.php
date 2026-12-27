<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A link between two records of one account, in a table without a model of its
 * own. It takes the account of the record it is made from, and the database
 * refuses it if the other record is in another.
 *
 * @property int $account_id
 */
class AccountLink extends Pivot
{
    protected static function booted(): void
    {
        static::creating(function (AccountLink $link): void {
            $link->account_id = $link->pivotParent?->getAttribute('account_id');
        });
    }
}
