<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_roles', function (Blueprint $table) {
            $table->json('wiring_category_order')->nullable()->after('name');
            $table->json('wiring_skill_orders')->nullable()->after('wiring_category_order');
        });
    }

    public function down(): void
    {
        Schema::table('job_roles', function (Blueprint $table) {
            $table->dropColumn(['wiring_category_order', 'wiring_skill_orders']);
        });
    }
};
