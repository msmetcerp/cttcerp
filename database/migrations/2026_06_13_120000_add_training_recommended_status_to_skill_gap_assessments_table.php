<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->string('training_recommended_status', 32)->default('no')->after('training_recommended');
        });

        DB::table('skill_gap_assessments')
            ->where('training_recommended', true)
            ->update(['training_recommended_status' => 'yes']);
    }

    public function down(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->dropColumn('training_recommended_status');
        });
    }
};
