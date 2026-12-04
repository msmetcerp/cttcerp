<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_criteria_job_role', function (Blueprint $table) {
            $table->unsignedInteger('domain_min_marks')->default(0)->change();
            $table->unsignedInteger('domain_max_marks')->default(5)->change();
            $table->unsignedInteger('domain_pass_marks')->default(2)->change();
        });

        // Update job roles where no domain marks have been customized yet (still at 0 / 0 / 0).
        $unconfiguredRoleIds = DB::table('assessment_criteria_job_role')
            ->select('job_role_id')
            ->groupBy('job_role_id')
            ->havingRaw('MAX(domain_max_marks) = 0 AND MAX(domain_pass_marks) = 0')
            ->pluck('job_role_id')
            ->all();

        if ($unconfiguredRoleIds !== []) {
            DB::table('assessment_criteria_job_role')
                ->whereIn('job_role_id', $unconfiguredRoleIds)
                ->where('domain_min_marks', 0)
                ->where('domain_max_marks', 0)
                ->where('domain_pass_marks', 0)
                ->update([
                    'domain_max_marks' => 5,
                    'domain_pass_marks' => 2,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('assessment_criteria_job_role', function (Blueprint $table) {
            $table->unsignedInteger('domain_min_marks')->default(0)->change();
            $table->unsignedInteger('domain_max_marks')->default(0)->change();
            $table->unsignedInteger('domain_pass_marks')->default(0)->change();
        });
    }
};
