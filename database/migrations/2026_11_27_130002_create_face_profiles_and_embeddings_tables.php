<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('model_name', 64)->default('opencv_sface_2021dec');
            $table->string('status', 32)->default('pending_approval');
            $table->string('enrollment_reason', 32);
            $table->boolean('twin_disambiguation_required')->default(false);
            $table->string('reference_photo_encrypted_path', 512)->nullable();
            $table->string('consent_version', 32);
            $table->timestamp('consented_at');
            $table->foreignId('consented_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by_warden_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'version'], 'uq_fp_student_version');
            $table->index(['student_id', 'status'], 'idx_fp_student_status');
        });

        Schema::create('face_embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('face_profile_id')->constrained('face_profiles')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->uuid('qdrant_point_id')->unique();
            $table->string('pose_type', 32);
            $table->boolean('is_centroid')->default(false);
            $table->binary('embedding_encrypted');
            $table->string('kms_key_id', 64);
            $table->decimal('quality_score', 5, 4);
            $table->decimal('blur_laplacian', 8, 2);
            $table->decimal('yaw_deg', 5, 2);
            $table->decimal('pitch_deg', 5, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->index('face_profile_id', 'idx_fe_profile');
            $table->index(['student_id', 'is_centroid'], 'idx_fe_student_centroid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_embeddings');
        Schema::dropIfExists('face_profiles');
    }
};
