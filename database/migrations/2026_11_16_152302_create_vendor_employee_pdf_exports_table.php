<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_employee_pdf_exports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('vendor_id')
                ->constrained('vendors')
                ->cascadeOnDelete();

            $table->string('batch_id', 100)->nullable()->index();

            $table->string('status', 50)->default('pending')->index();

            $table->unsignedInteger('total_employees')->default(0);

            $table->unsignedInteger('processed_employees')->default(0);

            $table->string('file_path')->nullable();

            $table->string('file_name')->nullable();

            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->index(['vendor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_employee_pdf_exports');
    }
};
