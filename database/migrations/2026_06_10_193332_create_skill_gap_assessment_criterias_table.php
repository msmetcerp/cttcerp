<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('skill_gap_assessment_criterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_gap_assessment_id')->constrained('skill_gap_assessments')->cascadeOnDelete();
            $table->foreignId('assessment_criteria_id')->constrained('assessment_criterias')->cascadeOnDelete();
            $table->integer('marks_secured')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('skill_gap_assessment_criterias');
    }
};
