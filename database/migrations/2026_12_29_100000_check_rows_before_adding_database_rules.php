<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The migrations after this one add rules that a row may already break. MySQL
 * cannot take back half a migration, so look first, and stop before anything
 * has changed.
 */
return new class extends Migration
{
    /**
     * The columns that name a parent with an account of its own, by table.
     */
    private const array PARENTS = [
        'domains' => ['project_id' => 'projects'],
        'issues' => ['project_id' => 'projects', 'status_id' => 'statuses', 'domain_id' => 'domains'],
        'comments' => ['issue_id' => 'issues'],
        'documents' => ['project_id' => 'projects'],
        'epics' => ['project_id' => 'projects'],
        'milestones' => ['epic_id' => 'epics'],
        'epic_issues' => ['epic_id' => 'epics', 'issue_id' => 'issues', 'milestone_id' => 'milestones'],
        'runs' => ['project_id' => 'projects', 'epic_id' => 'epics', 'issue_id' => 'issues'],
        'run_entries' => ['run_id' => 'runs', 'issue_id' => 'issues'],
        'follow_ups' => ['project_id' => 'projects', 'run_id' => 'runs', 'issue_id' => 'issues', 'became_issue_id' => 'issues'],
        'pick_up_lists' => ['project_id' => 'projects'],
        'pick_up_steps' => ['project_id' => 'projects'],
    ];

    private const array VALUES = [
        'epics' => ['status' => ['planned', 'in_progress', 'completed', 'canceled']],
        'runs' => ['result' => ['running', 'finished', 'reached_time_cap', 'stopped']],
        'run_entries' => ['outcome' => ['closed', 'needs_review', 'set_aside', 'stopped']],
        'integrations' => ['role' => ['planner', 'builder']],
        'statuses' => ['kind' => ['backlog', 'todo', 'in_progress', 'in_review', 'done', 'canceled']],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $problems = [...$this->otherAccounts(), ...$this->unknownValues(), ...$this->impossibleRows()];

        if ($problems !== []) {
            throw new RuntimeException("Nothing was changed. Correct these rows, then migrate again:\n- ".implode("\n- ", $problems));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }

    /**
     * @return list<string>
     */
    private function otherAccounts(): array
    {
        $problems = [];

        foreach (self::PARENTS as $table => $columns) {
            foreach ($columns as $column => $parent) {
                $ids = DB::table($table, 'child')->join("{$parent} as parent", 'parent.id', '=', "child.{$column}")
                    ->whereColumn('parent.account_id', '<>', 'child.account_id')->pluck('child.id');

                if ($ids->isNotEmpty()) {
                    $problems[] = "{$table} {$ids->implode(', ')}: {$column} is in another account.";
                }
            }
        }

        foreach (['issue_label' => ['label_id', 'labels'], 'issue_needs' => ['needed_issue_id', 'issues']] as $table => [$column, $parent]) {
            $ids = DB::table($table, 'link')->join('issues as issue', 'issue.id', '=', 'link.issue_id')
                ->join("{$parent} as other", 'other.id', '=', "link.{$column}")
                ->whereColumn('issue.account_id', '<>', 'other.account_id')->pluck('issue.id');

            if ($ids->isNotEmpty()) {
                $problems[] = "{$table} of issues {$ids->implode(', ')}: {$column} is in another account.";
            }
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function unknownValues(): array
    {
        $problems = [];

        foreach (self::VALUES as $table => $columns) {
            foreach ($columns as $column => $values) {
                // MySQL's text comparison ignores case and spaces at the end.
                $exact = DB::getDriverName() === 'sqlite' ? $column : "cast({$column} as binary)";
                $ids = DB::table($table)->whereRaw("{$exact} not in ('".implode("', '", $values)."')")->pluck('id');

                if ($ids->isNotEmpty()) {
                    $problems[] = "{$table} {$ids->implode(', ')}: {$column} has an unknown value.";
                }
            }
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function impossibleRows(): array
    {
        $found = [
            'issue_needs: these issues need themselves' => DB::table('issue_needs')
                ->whereColumn('issue_id', 'needed_issue_id')->pluck('issue_id'),
            'runs: these are on neither an epic nor an issue, or on both' => DB::table('runs')
                ->whereRaw('(epic_id is null) = (issue_id is null)')->pluck('id'),
            'follow_ups: several became each of these issues' => DB::table('follow_ups')->whereNotNull('became_issue_id')
                ->groupBy('became_issue_id')->havingRaw('count(*) > 1')->pluck('became_issue_id'),
            'epic_issues: several rows share a position in these epics' => DB::table('epic_issues')->whereNotNull('position')
                ->groupBy('epic_id', 'position')->havingRaw('count(*) > 1')->pluck('epic_id')->unique(),
        ];

        $problems = [];

        foreach ($found as $problem => $ids) {
            if ($ids->isNotEmpty()) {
                $problems[] = "{$problem}: {$ids->implode(', ')}.";
            }
        }

        return $problems;
    }
};
