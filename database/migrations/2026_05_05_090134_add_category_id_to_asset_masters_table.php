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
        Schema::table('asset_masters', function (Blueprint $table) {
            if (!Schema::hasColumn('asset_masters', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('id')->constrained()->onDelete('set null');
            } else {
                $table->foreign('category_id')->references('id')->on('categories')->onDelete('set null');
            }

            if (Schema::hasColumn('asset_masters', 'category')) {
                $table->dropColumn('category');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asset_masters', function (Blueprint $table) {
            //
        });
    }
};
