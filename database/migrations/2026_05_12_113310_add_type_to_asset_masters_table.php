<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_masters', function (Blueprint $table) {
            // 'type' defines what kind of asset this is (e.g. Fan, Light, PC, Projector)
            $table->string('type')->nullable()->after('name');
            // unit for quantity display (e.g. "units", "sets")
            $table->string('unit')->nullable()->after('type')->default('units');
        });
    }

    public function down(): void
    {
        Schema::table('asset_masters', function (Blueprint $table) {
            $table->dropColumn(['type', 'unit']);
        });
    }
};
