<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The accounts there are already get the issue
     * template a new account starts with.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->longText('issue_template')->nullable();
            $table->json('issue_headings')->nullable();
            $table->json('workflow_facts')->nullable();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->json('workflow_facts')->nullable();
        });

        $headings = ['Context', 'What should happen', 'Constraints', 'Done when', 'How to check'];

        DB::table('accounts')->update([
            'issue_template' => implode("\n\n", array_map(fn (string $heading): string => "## {$heading}", $headings))."\n",
            'issue_headings' => json_encode($headings),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('workflow_facts');
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['issue_template', 'issue_headings', 'workflow_facts']);
        });
    }
};
