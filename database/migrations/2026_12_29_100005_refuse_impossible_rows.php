<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SQLite cannot add a check to a table there already is, so there a trigger
 * does the same. Laravel rebuilds a table to change it on SQLite, which drops
 * its triggers: a later migration that does so must add them again.
 */
return new class extends Migration
{
    /**
     * What must hold, by table and name of the check. Columns are in braces,
     * and those that hold one of a few words are compared exactly.
     */
    private const array CHECKS = [
        'issue_need' => ['issue_need_other_issue_check' => '{issue_id} <> {needed_issue_id}'],
        'runs' => [
            'runs_epic_or_issue_check' => '({epic_id} is null) <> ({issue_id} is null)',
            'runs_result_check' => "{=result} in ('running', 'finished', 'reached_time_cap', 'stopped')",
        ],
        'epics' => ['epics_status_check' => "{=status} in ('planned', 'in_progress', 'completed', 'canceled')"],
        'run_entries' => ['run_entries_outcome_check' => "{=outcome} in ('closed', 'needs_review', 'set_aside', 'stopped')"],
        'integrations' => ['integrations_role_check' => "{=role} in ('planner', 'builder')"],
        'statuses' => ['statuses_kind_check' => "{=kind} in ('backlog', 'todo', 'in_progress', 'in_review', 'done', 'canceled')"],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('follow_ups', fn (Blueprint $table) => $table->unique('became_issue_id'));

        foreach (self::CHECKS as $table => $checks) {
            foreach ($checks as $name => $rule) {
                $this->addCheck($table, $name, $rule);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::CHECKS as $table => $checks) {
            foreach (array_keys($checks) as $name) {
                if ($this->isSqlite()) {
                    DB::statement("drop trigger {$name}_insert");
                    DB::statement("drop trigger {$name}_update");
                } else {
                    DB::statement("alter table {$table} drop constraint {$name}");
                }
            }
        }

        Schema::table('follow_ups', fn (Blueprint $table) => $table->dropUnique(['became_issue_id']));
    }

    private function addCheck(string $table, string $name, string $rule): void
    {
        if ($this->isSqlite()) {
            $rule = preg_replace('/\{=?(\w+)\}/', 'new.$1', $rule);

            foreach (['insert', 'update'] as $event) {
                DB::statement("create trigger {$name}_{$event} before {$event} on {$table} when not ({$rule}) "
                    ."begin select raise(abort, 'CHECK constraint failed: {$name}'); end");
            }

            return;
        }

        // MySQL's text comparison ignores case and spaces at the end, which the code does not.
        $rule = preg_replace(['/\{=(\w+)\}/', '/\{(\w+)\}/'], ['cast(`$1` as binary)', '`$1`'], $rule);

        DB::statement("alter table {$table} add constraint {$name} check ({$rule})");
    }

    private function isSqlite(): bool
    {
        return DB::getDriverName() === 'sqlite';
    }
};
