<?php

namespace App\Console\Commands;

use App\Actions\Linear\PlanLinearImport;
use App\Actions\Linear\WriteLinearImport;
use App\Models\Account;
use App\Support\Linear\LinearApi;
use App\Support\Linear\LinearException;
use App\Support\Linear\LinearImportPlan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Symfony\Component\Console\Formatter\OutputFormatter;

#[Signature('linear:import
    {--account= : The public ID of the account to import into}
    {--only=* : The keys of the teams to import, such as CB,CHA. All of them if left off}
    {--dry-run : Report what would be imported, and write nothing}')]
#[Description('Copy a Linear workspace into an account, once')]
class ImportLinear extends Command
{
    public function handle(LinearApi $linear, PlanLinearImport $planImport, WriteLinearImport $writeImport): int
    {
        $only = $this->only();
        $account = $only === null ? null : $this->account();

        if ($only === null || $account === null) {
            return self::FAILURE;
        }

        $this->info(__('Reading Linear for the account :name…', ['name' => $account->name]));

        try {
            $plan = $planImport->handle($account, $linear->read(), $only);
        } catch (LinearException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->report($plan);

        if ($plan->errors !== []) {
            $this->error(__('Nothing was written. Correct these in Linear, then run it again:'));
            $this->list($plan->errors);

            return self::FAILURE;
        }

        if ($plan->projects === []) {
            $this->info(__('There is nothing to import. Nothing was changed.'));

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info(__('This was a dry run. Nothing was written.'));

            return self::SUCCESS;
        }

        try {
            $writeImport->handle($account, $plan);
        } catch (QueryException $exception) {
            $this->error(__('The database refused a row, so nothing was written: :reason', ['reason' => $exception->getPrevious()?->getMessage()]));

            return self::FAILURE;
        }

        $this->info(__('Imported.'));

        return self::SUCCESS;
    }

    /**
     * The team keys given, or null if the option was given without one. An
     * empty list means every team.
     *
     * @return list<string>|null
     */
    private function only(): ?array
    {
        $given = $this->option('only');
        $keys = array_values(array_unique(preg_split('/[\s,]+/', Str::upper(implode(',', $given)), flags: PREG_SPLIT_NO_EMPTY) ?: []));

        if ($given !== [] && $keys === []) {
            $this->error(__('Give --only the keys of the teams to import, such as --only=CB,CHA.'));

            return null;
        }

        return $keys;
    }

    private function account(): ?Account
    {
        $wanted = $this->option('account');
        $accounts = Account::query()->when($wanted !== null, fn ($query) => $query->where('public_id', $wanted))->orderBy('id')->limit(2)->get();

        if ($accounts->count() === 1) {
            return $accounts->first();
        }

        $this->error(match (true) {
            $wanted !== null => __('There is no account with the public ID :id.', ['id' => $wanted]),
            $accounts->isEmpty() => __('There is no account to import into.'),
            default => __('There are several accounts. Choose one with --account and its public ID:'),
        });

        if ($wanted === null && $accounts->isNotEmpty()) {
            $this->list(
                Account::query()->orderBy('id')->get()->map(fn (Account $account): string => "{$account->public_id}  {$account->name}")->values()->all(),
            );
        }

        return null;
    }

    private function report(LinearImportPlan $plan): void
    {
        $counts = $plan->counts();

        if ($counts !== []) {
            $this->table(array_keys($counts[0]), $counts);
            $this->line(__('For the whole account: :labels new labels, :documents documents.', [
                'labels' => count($plan->labels), 'documents' => count($plan->documents),
            ]));
        }

        foreach ([...array_filter([__('Left alone') => $plan->skipped]), ...$plan->notes] as $about => $notes) {
            $this->newLine();
            $this->line("<options=bold>{$about}</> (".count($notes).')');
            $this->list($notes);
        }
    }

    /**
     * Print a list, without reading text from Linear as formatting.
     *
     * @param  array<int, string>  $lines
     */
    private function list(array $lines): void
    {
        foreach ($lines as $line) {
            $this->line('  - '.OutputFormatter::escape($line));
        }
    }
}
