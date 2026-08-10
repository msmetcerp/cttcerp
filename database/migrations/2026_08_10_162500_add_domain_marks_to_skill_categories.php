<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skill_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('skill_categories', 'domain_full_marks')) {
                $table->unsignedSmallInteger('domain_full_marks')->nullable()->after('name');
            }
            if (! Schema::hasColumn('skill_categories', 'domain_pass_marks')) {
                $table->unsignedSmallInteger('domain_pass_marks')->nullable()->after('domain_full_marks');
            }
        });
    }

    public function down(): void
    {
        Schema::table('skill_categories', function (Blueprint $table) {
            if (Schema::hasColumn('skill_categories', 'domain_pass_marks')) {
                $table->dropColumn('domain_pass_marks');
            }
            if (Schema::hasColumn('skill_categories', 'domain_full_marks')) {
                $table->dropColumn('domain_full_marks');
            }
        });
    }
};
