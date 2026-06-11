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
        Schema::table('assessment_criterias', function (Blueprint $table) {
            $table->dropColumn(['max_marks', 'pass_marks', 'fail_marks']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_criterias', function (Blueprint $table) {
            $table->integer('max_marks')->nullable();
            $table->integer('pass_marks')->nullable();
            $table->integer('fail_marks')->nullable();
        });
    }
};
