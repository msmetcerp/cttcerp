<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('is_skill_gap_assessor')->default(false)->after('phone');
            $table->boolean('is_skill_gap_faculty')->default(false)->after('is_skill_gap_assessor');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['is_skill_gap_assessor', 'is_skill_gap_faculty']);
        });
    }
};
