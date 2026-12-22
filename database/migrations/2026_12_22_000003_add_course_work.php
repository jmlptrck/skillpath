<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->boolean('course')->default(false);
        });
        Schema::table('modules', function (Blueprint $table) {
            $table->unsignedSmallInteger('number')->nullable();
            $table->string('level')->nullable();
        });
        Schema::create('exercise_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained();
            $table->string('task');
            $table->text('source');
            $table->boolean('verified')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id', 'task']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercise_submissions');
        Schema::table('modules', fn (Blueprint $table) => $table->dropColumn(['number', 'level']));
        Schema::table('lessons', fn (Blueprint $table) => $table->dropColumn('course'));
    }
};
