<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use JamesGifford\Auth\PublicId\PublicId;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Who last wrote a project's Pick up here, and when.
        Schema::create('pick_up_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->unique()->constrained()->cascadeOnDelete();
            $table->morphs('author');
            $table->string('author_model', 100)->nullable();
            $table->dateTime('written_at');
            $table->timestamps();
        });

        Schema::create('pick_up_steps', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', PublicId::maxLength())->unique();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->text('text');
            $table->text('command')->nullable();
            $table->boolean('is_done')->default(false);
            $table->timestamps();

            $table->unique(['project_id', 'position']);
        });

        Schema::table('runs', function (Blueprint $table) {
            $table->dateTime('pick_up_written_at')->nullable()->after('ended_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('runs', function (Blueprint $table) {
            $table->dropColumn('pick_up_written_at');
        });

        Schema::dropIfExists('pick_up_steps');
        Schema::dropIfExists('pick_up_lists');
    }
};
