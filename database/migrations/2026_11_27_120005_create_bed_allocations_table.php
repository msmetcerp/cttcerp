<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bed_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bed_id')->constrained('hostel_beds')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('academic_year', 20)->index();
            $table->date('allocation_date');
            $table->date('vacating_date')->nullable();
            $table->decimal('deposit_amount', 10, 2)->default(0.00);
            $table->enum('status', ['active', 'vacated', 'transferred', 'cancelled'])->default('active')->index();
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('vacated_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'status']);
            $table->index(['bed_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bed_allocations');
    }
};
