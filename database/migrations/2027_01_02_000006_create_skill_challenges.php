<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('skill');
            $table->string('active')->nullable()->unique();
            $table->text('brief')->nullable();
            $table->string('brief_key', 64)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('evidence')->nullable();
            $table->string('evidence_key', 64)->nullable();
            $table->boolean('assisted')->nullable();
            $table->json('decisions')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'brief_key']);
            $table->unique(['user_id', 'evidence_key']);
            $table->index(['team_id', 'reviewer_id', 'closed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_challenges');
    }
};
