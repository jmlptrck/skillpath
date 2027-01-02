<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnostic_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject');
            $table->string('active')->nullable();
            $table->json('paper');
            $table->json('answers');
            $table->json('flags');
            $table->unsignedInteger('revision')->default(0);
            $table->timestamp('deadline')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'active']);
            $table->index(['user_id', 'subject', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostic_attempts');
    }
};
