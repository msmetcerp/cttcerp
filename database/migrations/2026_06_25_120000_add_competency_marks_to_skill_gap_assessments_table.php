<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->decimal('competency_marks', 6, 2)->nullable()->after('competency_evaluation');
        });
    }

    public function down(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->dropColumn('competency_marks');
        });
    }
};
