<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('floor_id')->constrained('hostel_floors')->cascadeOnDelete();
            $table->string('room_number', 50);
            $table->enum('room_type', ['single', 'double', 'triple', 'dorm'])->default('double')->index();
            $table->enum('ac_type', ['ac', 'non_ac'])->default('non_ac')->index();
            $table->unsignedTinyInteger('capacity')->default(2);
            $table->decimal('base_rent', 10, 2)->default(0.00);
            $table->enum('status', ['active', 'maintenance', 'reserved', 'inactive'])->default('active')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['floor_id', 'room_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_rooms');
    }
};
