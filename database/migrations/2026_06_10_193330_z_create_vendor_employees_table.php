<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('vendor_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_role_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_ref_no')->nullable();
            $table->string('name');
            $table->string('gate_pass_no')->nullable();
            $table->string('gender')->nullable();
            $table->string('basic_qualification')->nullable();
            $table->string('grade')->nullable();
            $table->string('plant_area_location')->nullable();
            $table->string('department')->nullable();
            $table->string('designation')->nullable();
            $table->string('trade')->nullable();
            $table->string('id_type')->nullable();
            $table->string('id_proof_no')->nullable();
            $table->string('phone_number')->nullable();
            $table->text('address')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('vendor_employees');
    }
};
