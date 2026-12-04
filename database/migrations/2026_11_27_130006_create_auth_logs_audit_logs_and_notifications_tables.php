<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authentication_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('attendance_device_id')->nullable()->constrained('attendance_devices')->nullOnDelete();
            $table->foreignId('liveness_verification_id')->nullable()->constrained('liveness_verifications')->nullOnDelete();
            $table->string('channel', 32);
            $table->string('auth_outcome', 32);
            $table->decimal('similarity_score', 5, 4)->nullable();
            $table->string('ip_address', 45);
            $table->longText('failure_details')->nullable();
            $table->timestamp('created_at', 3)->useCurrent();

            $table->index(['student_id', 'created_at'], 'idx_al_student_time');
            $table->index(['auth_outcome', 'created_at'], 'idx_al_outcome_time');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 64);
            $table->string('action', 100);
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id');
            $table->longText('old_values')->nullable();
            $table->longText('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->char('prev_hash', 64);
            $table->char('record_hash', 64)->unique();
            $table->timestamp('created_at', 3)->useCurrent();

            $table->index(['entity_type', 'entity_id'], 'idx_audit_entity');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type', 120);
            $table->unsignedBigInteger('notifiable_id');
            $table->string('channel', 32)->default('DATABASE');
            $table->string('delivery_status', 20)->default('QUEUED');
            $table->string('provider_message_id', 128)->nullable();
            $table->longText('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'idx_notif_user_read');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('authentication_logs');
    }
};
