<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_criteria_job_role', function (Blueprint $table) {
            $table->unsignedInteger('domain_min_marks')->default(0)->after('pass_marks');
            $table->unsignedInteger('domain_max_marks')->default(0)->after('domain_min_marks');
            $table->unsignedInteger('domain_pass_marks')->default(0)->after('domain_max_marks');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_criteria_job_role', function (Blueprint $table) {
            $table->dropColumn(['domain_min_marks', 'domain_max_marks', 'domain_pass_marks']);
        });
    }
};