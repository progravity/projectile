<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The integrations there are already become Planners,
     * and one added from now on is a Builder unless it is given a role.
     */
    public function up(): void
    {
        Schema::table('integrations', function (Blueprint $table) {
            $table->string('role', 20)->default('planner')->after('name');
            $table->string('model', 100)->nullable()->after('role');
        });

        Schema::table('integrations', function (Blueprint $table) {
            $table->string('role', 20)->default('builder')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('integrations', function (Blueprint $table) {
            $table->dropColumn(['role', 'model']);
        });
    }
};
