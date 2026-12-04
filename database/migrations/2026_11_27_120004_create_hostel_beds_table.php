<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hostel_room_id')->constrained('hostel_rooms')->cascadeOnDelete();
            $table->string('bed_number', 50);
            $table->enum('status', ['available', 'occupied', 'maintenance', 'reserved'])->default('available')->index();
            $table->decimal('monthly_rent', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['hostel_room_id', 'bed_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_beds');
    }
};
