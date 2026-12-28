<?php

namespace App\Livewire\Concerns;

use App\Livewire\Shell\Sidebar;
use App\Models\Account;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * For a page that shows and changes one account's data. The page keeps the
 * account it was opened in, even if the user switches accounts in another tab,
 * and looks everything up through it again on every request.
 */
trait ActsInAccount
{
    use RequiresSignedInUser;

    #[Locked]
    public string $accountId = '';

    /**
     * The account this page was opened in, while the user belongs to it.
     */
    protected function account(): Account
    {
        if ($this->accountId === '') {
            $this->accountId = $this->user()->currentAccount->public_id ?? abort(403);
        }

        return Account::query()
            ->where('public_id', $this->accountId)
            ->whereRelation('memberships', 'user_id', $this->user()->id)
            ->firstOrFail();
    }

    /**
     * Make a change for one of the page's forms, if the user may. It is saved
     * together with its history, or not at all. Errors are
     * reported on the form's own fields: "name" becomes "projectForm.name".
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    protected function change(Closure $change, string $form = '', string $ability = 'contribute'): mixed
    {
        $this->authorize($ability, $this->account());
        $this->resetErrorBag();

        try {
            $result = DB::transaction($change);
            $this->dispatch('account-changed')->to(Sidebar::class);

            return $result;
        } catch (ValidationException $exception) {
            if ($form === '') {
                throw $exception;
            }

            $errors = [];

            foreach ($exception->errors() as $field => $messages) {
                $errors["{$form}.{$field}"] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }
}
