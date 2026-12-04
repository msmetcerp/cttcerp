<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liveness_verifications', function (Blueprint $table) {
            $table->id();
            $table->char('challenge_nonce', 64)->unique();
            $table->string('challenge_type', 32);
            $table->boolean('liveness_passed');
            $table->decimal('liveness_score', 5, 4);
            $table->string('suspected_attack_type', 32)->default('NONE');
            $table->unsignedTinyInteger('frames_analyzed');
            $table->string('model_version', 64);
            $table->unsignedSmallInteger('inference_ms');
            $table->timestamp('created_at', 3)->useCurrent();
        });

        Schema::create('student_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('gate_pass_id')->nullable()->constrained('hostel_gate_passes')->nullOnDelete();
            $table->string('permission_type', 32);
            $table->dateTime('valid_from');
            $table->dateTime('valid_until');
            $table->boolean('curfew_exempt')->default(false);
            $table->timestamp('parent_notified_at')->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->foreignId('approved_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'status', 'valid_from', 'valid_until'], 'idx_sp_student_window');
        });

        Schema::create('warden_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approver_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('secondary_approver_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approval_type', 32);
            $table->string('auth_method', 32);
            $table->string('decision', 20);
            $table->string('reason_code', 64);
            $table->text('remarks');
            $table->timestamp('approved_at', 3)->useCurrent();
            $table->timestamp('secondary_approved_at', 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warden_approvals');
        Schema::dropIfExists('student_permissions');
        Schema::dropIfExists('liveness_verifications');
    }
};
