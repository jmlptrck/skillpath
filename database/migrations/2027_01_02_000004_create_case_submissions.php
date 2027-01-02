<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('assignment');
            $table->json('responses');
            $table->json('checks');
            $table->json('files');
            $table->timestamps();
            $table->index(['user_id', 'assignment']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_submissions');
    }
};
