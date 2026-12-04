<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_criteria_job_role', function (Blueprint $table) {
            $table->integer('min_marks')->default(0)->change();
            $table->integer('max_marks')->default(0)->change();
            $table->integer('pass_marks')->default(0)->change();
            $table->unsignedInteger('domain_min_marks')->default(0)->change();
            $table->unsignedInteger('domain_max_marks')->default(0)->change();
            $table->unsignedInteger('domain_pass_marks')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('assessment_criteria_job_role', function (Blueprint $table) {
            $table->unsignedInteger('domain_min_marks')->default(0)->change();
            $table->unsignedInteger('domain_max_marks')->default(5)->change();
            $table->unsignedInteger('domain_pass_marks')->default(2)->change();
        });
    }
};
