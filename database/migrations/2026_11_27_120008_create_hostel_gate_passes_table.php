<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_gate_passes', function (Blueprint $table) {
            $table->id();
            $table->string('pass_number', 50)->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->dateTime('departure_time');
            $table->dateTime('expected_return_time');
            $table->dateTime('actual_return_time')->nullable();
            $table->text('purpose');
            $table->string('destination');
            $table->enum('approval_status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('approval_remarks')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('security_guard_out_time')->nullable();
            $table->foreignId('security_guard_out_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('security_guard_in_time')->nullable();
            $table->foreignId('security_guard_in_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['inside', 'outside', 'late', 'expired'])->default('inside')->index();
            $table->boolean('parent_consent')->default(false);
            $table->string('parent_consent_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'status']);
            $table->index(['approval_status', 'departure_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_gate_passes');
    }
};
