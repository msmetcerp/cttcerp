<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            if (! Schema::hasColumn('skill_gap_assessments', 'domain_marks_by_category')) {
                $table->json('domain_marks_by_category')->nullable()->after('competency_marks');
            }
        });
    }

    public function down(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            if (Schema::hasColumn('skill_gap_assessments', 'domain_marks_by_category')) {
                $table->dropColumn('domain_marks_by_category');
            }
        });
    }
};
