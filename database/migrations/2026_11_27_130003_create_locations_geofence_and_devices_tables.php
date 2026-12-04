<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approved_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hostel_building_id')->nullable()->constrained('hostel_buildings')->nullOnDelete();
            $table->string('name', 128);
            $table->string('location_type', 32);
            $table->decimal('center_latitude', 10, 7);
            $table->decimal('center_longitude', 10, 7);
            $table->unsignedSmallInteger('radius_meters')->default(45);
            $table->longText('polygon_geojson')->nullable();
            $table->longText('wifi_bssid_hashes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('geofence_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approved_location_id')->unique()->constrained('approved_locations')->cascadeOnDelete();
            $table->unsignedSmallInteger('max_gps_accuracy_meters')->default(35);
            $table->boolean('block_mock_location')->default(true);
            $table->unsignedSmallInteger('max_plausible_speed_kmh')->default(120);
            $table->boolean('allow_wifi_bssid_fallback')->default(true);
            $table->boolean('allow_dynamic_qr_fallback')->default(true);
            $table->decimal('min_liveness_score', 4, 3)->default(0.850);
            $table->decimal('min_face_match_1to1', 4, 3)->default(0.400);
            $table->decimal('min_face_match_1ton', 4, 3)->default(0.480);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('attendance_devices', function (Blueprint $table) {
            $table->id();
            $table->uuid('device_uuid')->unique();
            $table->string('device_type', 32);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('hostel_building_id')->nullable()->constrained('hostel_buildings')->nullOnDelete();
            $table->string('device_name', 128);
            $table->char('device_fingerprint_hash', 64);
            $table->text('public_key_pem')->nullable();
            $table->unsignedBigInteger('last_synced_seq')->default(0);
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'idx_ad_user_status');
            $table->index(['hostel_building_id', 'device_type'], 'idx_ad_hostel_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_devices');
        Schema::dropIfExists('geofence_settings');
        Schema::dropIfExists('approved_locations');
    }
};
