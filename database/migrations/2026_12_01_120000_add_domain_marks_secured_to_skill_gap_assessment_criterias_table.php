<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skill_gap_assessment_criterias', function (Blueprint $table) {
            if (! Schema::hasColumn('skill_gap_assessment_criterias', 'domain_marks_secured')) {
                $table->decimal('domain_marks_secured', 8, 2)->nullable()->after('marks_secured');
            }
        });
    }

    public function down(): void
    {
        Schema::table('skill_gap_assessment_criterias', function (Blueprint $table) {
            if (Schema::hasColumn('skill_gap_assessment_criterias', 'domain_marks_secured')) {
                $table->dropColumn('domain_marks_secured');
            }
        });
    }
};
