<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['projects', 'domains', 'labels', 'issues', 'comments', 'documents', 'epics', 'milestones'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('imported_from', 100)->nullable();
                // The account comes second, or MySQL would drop the index its foreign key made for itself.
                $table->unique(['imported_from', 'account_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropUnique(['imported_from', 'account_id']));
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('imported_from'));
        }
    }
};
