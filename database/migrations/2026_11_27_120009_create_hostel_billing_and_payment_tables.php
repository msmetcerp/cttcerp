<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Fee Categories
        Schema::create('hostel_fee_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->boolean('is_refundable')->default(false);
            $table->boolean('is_recurring')->default(true);
            $table->decimal('default_tax_percentage', 5, 2)->default(0.00);
            $table->string('gl_account_code', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Fee Structures
        Schema::create('hostel_fee_structures', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('academic_year', 20)->index();
            $table->foreignId('building_id')->nullable()->constrained('hostel_buildings')->nullOnDelete();
            $table->enum('room_type', ['single', 'double', 'triple', 'dorm'])->nullable();
            $table->enum('ac_type', ['ac', 'non_ac'])->nullable();
            $table->enum('billing_cycle', ['monthly', 'quarterly', 'semester', 'annual', 'one_time'])->default('monthly');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Fee Structure Items
        Schema::create('hostel_fee_structure_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_structure_id')->constrained('hostel_fee_structures')->cascadeOnDelete();
            $table->foreignId('fee_category_id')->constrained('hostel_fee_categories')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->boolean('is_optional')->default(false);
            $table->timestamps();
        });

        // 4. Invoices
        Schema::create('hostel_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('bed_allocation_id')->constrained('bed_allocations')->restrictOnDelete();
            $table->string('academic_year', 20)->index();
            $table->string('billing_cycle', 30)->default('monthly');
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_date')->index();
            $table->decimal('subtotal', 10, 2)->default(0.00);
            $table->decimal('concession_amount', 10, 2)->default(0.00);
            $table->decimal('tax_amount', 10, 2)->default(0.00);
            $table->decimal('late_fee_amount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('balance_amount', 10, 2)->default(0.00);
            $table->enum('status', ['unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled', 'waived'])->default('unpaid')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 5. Invoice Items
        Schema::create('hostel_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('hostel_invoices')->cascadeOnDelete();
            $table->foreignId('fee_category_id')->constrained('hostel_fee_categories')->restrictOnDelete();
            $table->string('description', 255);
            $table->decimal('unit_amount', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->decimal('net_amount', 10, 2);
            $table->timestamps();
        });

        // 6. Payments
        Schema::create('hostel_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 50)->unique();
            $table->foreignId('invoice_id')->constrained('hostel_invoices')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'upi', 'online_gateway', 'cheque', 'pos'])->default('online_gateway');
            $table->string('transaction_reference', 100)->nullable()->index();
            $table->dateTime('payment_date');
            $table->enum('status', ['pending', 'successful', 'failed', 'refunded'])->default('successful')->index();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 7. No Dues Certificates
        Schema::create('hostel_no_dues_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_number', 50)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('bed_allocation_id')->constrained('bed_allocations')->restrictOnDelete();
            $table->string('academic_year', 20)->index();
            $table->date('issue_date');
            $table->enum('status', ['pending', 'cleared', 'rejected'])->default('pending')->index();
            $table->decimal('unpaid_dues_amount', 10, 2)->default(0.00);
            $table->decimal('caution_deposit_refunded', 10, 2)->default(0.00);
            $table->boolean('warden_clearance')->default(false);
            $table->foreignId('warden_cleared_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('accountant_clearance')->default(false);
            $table->foreignId('accountant_cleared_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_no_dues_certificates');
        Schema::dropIfExists('hostel_payments');
        Schema::dropIfExists('hostel_invoice_items');
        Schema::dropIfExists('hostel_invoices');
        Schema::dropIfExists('hostel_fee_structure_items');
        Schema::dropIfExists('hostel_fee_structures');
        Schema::dropIfExists('hostel_fee_categories');
    }
};
