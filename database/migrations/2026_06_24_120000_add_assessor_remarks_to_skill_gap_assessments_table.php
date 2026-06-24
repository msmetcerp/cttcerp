<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->text('assessor_remarks')->nullable()->after('participant_remarks');
        });
    }

    public function down(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->dropColumn('assessor_remarks');
        });
    }
};
