<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vendor_employees', function (Blueprint $table) {
            $table->index('employee_ref_no', 'idx_ve_employee_ref_no');
            $table->index('gate_pass_no', 'idx_ve_gate_pass_no');
            $table->index(['vendor_id', 'job_role_id'], 'idx_ve_vendor_job_role');
        });

        Schema::table('vendor_skill_gap_assignments', function (Blueprint $table) {
            $table->index(['assessor_id', 'status', 'skill_gap_assessment_id'], 'idx_vsga_assessor_status_assessment');
            $table->index(['assessor_id', 'signed_at'], 'idx_vsga_assessor_signed');
        });

        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->index(['assessor_id', 'status'], 'idx_sga_assessor_status');
            $table->index('assessment_date', 'idx_sga_assessment_date');
        });

        Schema::table('skill_gap_assessment_criterias', function (Blueprint $table) {
            $table->index(['skill_gap_assessment_id', 'assessment_criteria_id'], 'idx_sgac_assessment_criteria');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skill_gap_assessment_criterias', function (Blueprint $table) {
            $table->dropIndex('idx_sgac_assessment_criteria');
        });

        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->dropIndex('idx_sga_assessor_status');
            $table->dropIndex('idx_sga_assessment_date');
        });

        Schema::table('vendor_skill_gap_assignments', function (Blueprint $table) {
            $table->dropIndex('idx_vsga_assessor_status_assessment');
            $table->dropIndex('idx_vsga_assessor_signed');
        });

        Schema::table('vendor_employees', function (Blueprint $table) {
            $table->dropIndex('idx_ve_employee_ref_no');
            $table->dropIndex('idx_ve_gate_pass_no');
            $table->dropIndex('idx_ve_vendor_job_role');
        });
    }
};
