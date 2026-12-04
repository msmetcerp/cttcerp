<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('current_movement_status', 20)->default('INSIDE')->index();
            $table->unsignedBigInteger('last_transaction_id')->nullable()->index();
            $table->string('biometric_consent_status', 20)->default('PENDING')->index();
            $table->boolean('is_minor')->default(false);
            $table->string('non_biometric_pin_hash', 255)->nullable();
        });

        Schema::table('hostel_buildings', function (Blueprint $table) {
            $table->time('curfew_start_time')->default('21:00:00');
            $table->time('curfew_end_time')->default('06:00:00');
            $table->unsignedTinyInteger('curfew_grace_minutes')->default(10);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['current_movement_status']);
            $table->dropIndex(['last_transaction_id']);
            $table->dropIndex(['biometric_consent_status']);
            $table->dropColumn([
                'current_movement_status',
                'last_transaction_id',
                'biometric_consent_status',
                'is_minor',
                'non_biometric_pin_hash',
            ]);
        });

        Schema::table('hostel_buildings', function (Blueprint $table) {
            $table->dropColumn([
                'curfew_start_time',
                'curfew_end_time',
                'curfew_grace_minutes',
            ]);
        });
    }
};
