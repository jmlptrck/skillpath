<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mock_interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('track');
            $table->string('mode');
            $table->json('paper');
            $table->json('answers');
            $table->timestamp('deadline')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->text('reflection')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mock_interviews');
    }
};
