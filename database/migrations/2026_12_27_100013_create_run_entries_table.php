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
        Schema::create('run_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->string('outcome', 20)->nullable();
            $table->string('commit', 64)->nullable();
            $table->boolean('checks_passed')->nullable();
            $table->text('question')->nullable();
            $table->text('note')->nullable();
            $table->longText('deviations')->nullable();
            $table->longText('noticed')->nullable();
            $table->longText('deploy_notes')->nullable();
            $table->longText('draft_copy')->nullable();
            $table->timestamps();

            $table->unique(['run_id', 'issue_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('run_entries');
    }
};
