<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('project');
            $table->unsignedTinyInteger('stage');
            $table->text('evidence');
            $table->timestamps();
            $table->unique(['user_id', 'project', 'stage']);
        });
        Schema::create('final_sittings', function (Blueprint $table) {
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
            $table->index(['user_id', 'submitted_at']);
        });
        Schema::create('portfolio_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('category');
            $table->date('completed');
            $table->json('details');
            $table->json('files');
            $table->timestamps();
            $table->index(['user_id', 'category', 'completed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_entries');
        Schema::dropIfExists('final_sittings');
        Schema::dropIfExists('project_steps');
    }
};
