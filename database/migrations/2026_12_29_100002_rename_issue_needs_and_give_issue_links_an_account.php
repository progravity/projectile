<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Names issue_needs the way issue_label is named, and gives both the account
 * of their issue, which the next migration holds them to.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->rename('issue_needs', 'issue_need');

        foreach (['issue_label', 'issue_need'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('account_id')->nullable()->first();
            });

            DB::table($name)->update([
                'account_id' => DB::raw("(select issues.account_id from issues where issues.id = {$name}.issue_id)"),
            ]);

            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('account_id')->nullable(false)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['issue_label', 'issue_need'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('account_id');
            });
        }

        $this->rename('issue_need', 'issue_needs');
    }

    /**
     * Rename the table with its foreign keys and their index, which MySQL
     * would leave under the old name.
     */
    private function rename(string $from, string $to): void
    {
        Schema::table($from, function (Blueprint $table) {
            $table->dropForeign(['issue_id']);
            $table->dropForeign(['needed_issue_id']);
        });

        if (Schema::hasIndex($from, "{$from}_needed_issue_id_foreign")) {
            Schema::table($from, fn (Blueprint $table) => $table->dropIndex("{$from}_needed_issue_id_foreign"));
        }

        Schema::rename($from, $to);

        Schema::table($to, function (Blueprint $table) {
            $table->foreign('issue_id')->references('id')->on('issues')->cascadeOnDelete();
            $table->foreign('needed_issue_id')->references('id')->on('issues')->cascadeOnDelete();
        });
    }
};
