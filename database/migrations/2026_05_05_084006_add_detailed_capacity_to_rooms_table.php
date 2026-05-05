<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->integer('pc_count')->default(0)->after('capacity');
            $table->json('pc_config')->nullable()->after('pc_count'); // Store brands/specs
            $table->json('assets')->nullable()->after('pc_config');    // Store lights, fans, whiteboards
            $table->boolean('has_ac')->default(false);
            $table->boolean('has_projector')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            //
        });
    }
};
