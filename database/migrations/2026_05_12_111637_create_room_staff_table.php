<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->enum('role', ['lab_incharge', 'main_faculty', 'assistant_faculty']);
            $table->timestamps();

            // Prevent duplicate assignments of the same employee+role to the same room
            $table->unique(['room_id', 'employee_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_staff');
    }
};
