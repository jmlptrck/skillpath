<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coding_workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('context');
            $table->string('track');
            $table->string('title');
            $table->text('source');
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
            $table->unique(['user_id','context']);
        });
        Schema::create('coding_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coding_workspace_id')->constrained()->cascadeOnDelete();
            $table->text('source');
            $table->text('output');
            $table->boolean('matched')->nullable();
            $table->text('feedback');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coding_checks');
        Schema::dropIfExists('coding_workspaces');
    }
};
