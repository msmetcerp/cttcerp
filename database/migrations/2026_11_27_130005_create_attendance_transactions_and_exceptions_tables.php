<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('idempotency_key')->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('bed_allocation_id')->constrained('bed_allocations')->restrictOnDelete();
            $table->foreignId('hostel_building_id')->constrained('hostel_buildings')->restrictOnDelete();
            $table->string('direction', 10);
            $table->string('source_channel', 32);
            $table->string('verification_status', 32);
            $table->foreignId('attendance_device_id')->nullable()->constrained('attendance_devices')->nullOnDelete();
            $table->foreignId('approved_location_id')->nullable()->constrained('approved_locations')->nullOnDelete();
            $table->foreignId('liveness_verification_id')->nullable()->constrained('liveness_verifications')->nullOnDelete();
            $table->foreignId('student_permission_id')->nullable()->constrained('student_permissions')->nullOnDelete();
            $table->foreignId('paired_transaction_id')->nullable()->constrained('attendance_transactions')->nullOnDelete();
            $table->decimal('face_match_score', 5, 4)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('gps_accuracy_meters', 6, 2)->nullable();
            $table->string('location_method', 32);
            $table->unsignedInteger('duration_outside_minutes')->nullable();
            $table->boolean('is_late')->default(false);
            $table->unsignedInteger('late_by_minutes')->default(0);
            $table->boolean('is_retroactive')->default(false);
            $table->unsignedBigInteger('supersedes_transaction_id')->nullable();
            $table->string('audit_photo_encrypted_path', 512)->nullable();
            $table->dateTime('client_captured_at', 3);
            $table->dateTime('occurred_at', 3);
            $table->timestamp('created_at', 3)->useCurrent();

            $table->index(['student_id', 'occurred_at'], 'idx_at_student_occurred');
            $table->index(['hostel_building_id', 'direction', 'occurred_at'], 'idx_at_hostel_dir_time');
            $table->index('paired_transaction_id', 'idx_at_paired');
        });

        Schema::create('movement_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('hostel_building_id')->constrained('hostel_buildings')->restrictOnDelete();
            $table->string('exception_type', 32);
            $table->string('severity', 16);
            $table->string('status', 20)->default('OPEN');
            $table->foreignId('source_transaction_id')->nullable()->constrained('attendance_transactions')->nullOnDelete();
            $table->foreignId('compensating_transaction_id')->nullable()->constrained('attendance_transactions')->nullOnDelete();
            $table->foreignId('warden_approval_id')->nullable()->constrained('warden_approvals')->nullOnDelete();
            $table->longText('evidence_json')->nullable();
            $table->timestamp('detected_at', 3)->useCurrent();
            $table->timestamp('resolved_at', 3)->nullable();

            $table->index(['hostel_building_id', 'status', 'severity'], 'idx_me_hostel_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movement_exceptions');
        Schema::dropIfExists('attendance_transactions');
    }
};
