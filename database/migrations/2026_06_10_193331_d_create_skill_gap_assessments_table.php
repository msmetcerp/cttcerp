<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('skill_gap_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_employee_id')->constrained()->cascadeOnDelete();
            $table->date('assessment_date');
            $table->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('strength_observed')->nullable();
            $table->text('area_of_improvement')->nullable();
            $table->string('overall_competency')->nullable();
            $table->boolean('training_recommended')->default(false);
            $table->text('training_needs')->nullable();
            $table->text('participant_remarks')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('skill_gap_assessments');
    }
};
