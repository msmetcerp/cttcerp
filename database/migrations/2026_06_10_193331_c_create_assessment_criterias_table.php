<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('assessment_criterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('specific_skill_id')->constrained()->cascadeOnDelete();
            $table->text('description');
            $table->integer('max_marks');
            $table->integer('pass_marks');
            $table->integer('fail_marks')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('assessment_criterias');
    }
};
