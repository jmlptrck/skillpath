<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('activity');
            $table->string('version');
            $table->string('title');
            $table->string('difficulty');
            $table->string('topic');
            $table->string('mode');
            $table->unsignedInteger('seed');
            $table->json('settings')->nullable();
            $table->json('hints')->nullable();
            $table->json('draft')->nullable();
            $table->json('feedback')->nullable();
            $table->json('files')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->timestamp('deadline')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'activity', 'submitted_at']);
        });
        Schema::create('practice_bookmarks', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('activity');
            $table->primary(['user_id', 'activity']);
        });
        Schema::create('practice_days', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('seconds')->default(0);
            $table->primary(['user_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_days');
        Schema::dropIfExists('practice_bookmarks');
        Schema::dropIfExists('practice_runs');
    }
};
