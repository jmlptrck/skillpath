<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->string('scope')->default('lesson');
            $table->unique(['lesson_id', 'scope']);
            $table->dropUnique(['lesson_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('assessments')->where('scope', '!=', 'lesson')->exists()) {
            throw new RuntimeException('Cannot remove assessment scope while published exams exist.');
        }

        Schema::table('assessments', function (Blueprint $table) {
            $table->unique('lesson_id');
            $table->dropUnique(['lesson_id', 'scope']);
            $table->dropColumn('scope');
        });
    }
};
