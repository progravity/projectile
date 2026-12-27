<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('epic_issues', function (Blueprint $table) {
            $table->unique(['epic_id', 'position']);
            $table->dropIndex(['epic_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('epic_issues', function (Blueprint $table) {
            $table->index(['epic_id', 'position']);
            $table->dropUnique(['epic_id', 'position']);
        });
    }
};
