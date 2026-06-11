<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vendor_skill_gap_assignments', function (Blueprint $table) {
            $table->unique(['vendor_employee_id', 'assessor_id'], 'vendor_employee_assessor_unique');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_skill_gap_assignments', function (Blueprint $table) {
            $table->dropUnique('vendor_employee_assessor_unique');
        });
    }
};
