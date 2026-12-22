<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('free_study')->default(false);
            $table->unsignedSmallInteger('goal_minutes')->default(30);
            $table->timestamp('last_pulse_at')->nullable();
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_path_id')->constrained();
            $table->string('slug')->unique();
            $table->string('title');
            $table->timestamps();
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->foreignId('module_id')->nullable()->constrained();
            $table->string('topic')->nullable();
            $table->string('difficulty')->default('Beginner');
            $table->string('keywords')->nullable();
        });

        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->timestamp('opened_at')->nullable();
            $table->unsignedTinyInteger('position')->default(0);
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->json('questions')->nullable();
            $table->foreignId('retry_of')->nullable()->constrained('attempts')->cascadeOnDelete();
            $table->unsignedSmallInteger('question_index')->nullable();
        });

        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained();
            $table->text('body');
            $table->timestamps();
            $table->index(['user_id', 'lesson_id']);
        });

        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained();
            $table->foreignId('assessment_id')->nullable()->constrained();
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
            $table->unique(['user_id', 'assessment_id']);
        });

        Schema::create('study_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('seconds')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'day']);
        });

        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event');
            $table->string('label');
            $table->unsignedSmallInteger('points');
            $table->timestamps();
            $table->unique(['user_id', 'event']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        foreach (['achievements', 'rewards', 'study_days', 'bookmarks', 'notes'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('attempts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('retry_of');
            $table->dropColumn(['questions', 'question_index']);
        });
        Schema::table('lesson_progress', fn (Blueprint $table) => $table->dropColumn(['opened_at', 'position']));
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('module_id');
            $table->dropColumn(['topic', 'difficulty', 'keywords']);
        });
        Schema::dropIfExists('modules');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['free_study', 'goal_minutes', 'last_pulse_at']));
    }
};
