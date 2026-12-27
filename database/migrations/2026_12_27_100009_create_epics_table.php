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
        Schema::create('epics', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', PublicId::maxLength())->unique();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->morphs('author');
            $table->string('name', 100);
            $table->string('slug');
            $table->string('summary');
            $table->string('status', 20);
            $table->longText('outcome')->nullable();
            $table->longText('done_means')->nullable();
            $table->longText('not_included')->nullable();
            $table->longText('after_run')->nullable();
            $table->string('repository')->nullable();
            $table->string('branch')->nullable();
            $table->string('commit_message_form')->nullable();
            $table->unsignedSmallInteger('time_cap_hours')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('epics');
    }
};
