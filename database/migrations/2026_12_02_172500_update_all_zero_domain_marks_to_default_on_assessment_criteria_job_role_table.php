<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('assessment_criteria_job_role')
            ->where('domain_min_marks', 0)
            ->where('domain_max_marks', 0)
            ->where('domain_pass_marks', 0)
            ->update([
                'domain_max_marks' => 5,
                'domain_pass_marks' => 2,
            ]);
    }

    public function down(): void
    {
        //
    }
};
