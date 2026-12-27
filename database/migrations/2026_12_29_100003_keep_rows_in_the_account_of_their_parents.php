<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Has each foreign key to a parent also match the parent's account, so the
 * database refuses a row that names a record of another account.
 */
return new class extends Migration
{
    /**
     * For each table, its columns that name a parent, with the parent's table
     * and what happens to the row when the parent is deleted.
     */
    private const array CHILDREN = [
        'domains' => ['project_id' => ['projects', 'cascade']],
        'issues' => ['project_id' => ['projects', 'cascade'], 'status_id' => ['statuses', 'restrict'], 'domain_id' => ['domains', 'set null']],
        'issue_label' => ['issue_id' => ['issues', 'cascade'], 'label_id' => ['labels', 'cascade']],
        'issue_need' => ['issue_id' => ['issues', 'cascade'], 'needed_issue_id' => ['issues', 'cascade']],
        'comments' => ['issue_id' => ['issues', 'cascade']],
        'documents' => ['project_id' => ['projects', 'cascade']],
        'epics' => ['project_id' => ['projects', 'cascade']],
        'milestones' => ['epic_id' => ['epics', 'cascade']],
        'epic_issues' => ['epic_id' => ['epics', 'cascade'], 'issue_id' => ['issues', 'cascade'], 'milestone_id' => ['milestones', 'set null']],
        'runs' => ['project_id' => ['projects', 'cascade'], 'epic_id' => ['epics', 'cascade'], 'issue_id' => ['issues', 'cascade']],
        'run_entries' => ['run_id' => ['runs', 'cascade'], 'issue_id' => ['issues', 'cascade']],
        'follow_ups' => [
            'project_id' => ['projects', 'cascade'], 'run_id' => ['runs', 'set null'],
            'issue_id' => ['issues', 'set null'], 'became_issue_id' => ['issues', 'set null'],
        ],
        'pick_up_lists' => ['project_id' => ['projects', 'cascade']],
        'pick_up_steps' => ['project_id' => ['projects', 'cascade']],
    ];

    private const array PARENTS = ['projects', 'domains', 'statuses', 'labels', 'issues', 'epics', 'milestones', 'runs'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::PARENTS as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->unique(['id', 'account_id']));
        }

        foreach (self::CHILDREN as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($name, $columns) {
                foreach ($columns as $column => [$parent, $onDelete]) {
                    $table->index([$column, 'account_id']);
                    $key = $table->foreign([$column, 'account_id'], $this->keyName($name, $column))
                        ->references(['id', 'account_id'])->on($parent);

                    // Emptying a pair of columns would empty the account too. The key there
                    // already is stays beside the new one, and empties only its own column.
                    if ($onDelete !== 'set null') {
                        $key->onDelete($onDelete);
                        $table->dropForeign([$column]);
                    }
                }
            });

            // The index MySQL made for the old key, unless it dropped it in favor of the new one.
            foreach (array_keys($columns) as $column) {
                if (Schema::hasIndex($name, "{$name}_{$column}_foreign")) {
                    Schema::table($name, fn (Blueprint $table) => $table->dropIndex("{$name}_{$column}_foreign"));
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::CHILDREN as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($name, $columns) {
                foreach ($columns as $column => [$parent, $onDelete]) {
                    // SQLite finds a foreign key by its columns, and MySQL by its name.
                    $table->dropForeign(DB::getDriverName() === 'sqlite' ? [$column, 'account_id'] : $this->keyName($name, $column));
                    $table->index($column, "{$name}_{$column}_foreign");
                    $table->dropIndex([$column, 'account_id']);

                    if ($onDelete !== 'set null') {
                        $table->foreign($column)->references('id')->on($parent)->onDelete($onDelete);
                    }
                }
            });
        }

        foreach (self::PARENTS as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropUnique(['id', 'account_id']));
        }
    }

    private function keyName(string $table, string $column): string
    {
        return "{$table}_{$column}_same_account";
    }
};
