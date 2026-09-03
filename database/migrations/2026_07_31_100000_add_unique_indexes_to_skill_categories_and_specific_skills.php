<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure AUTO_INCREMENT before unique indexes / future inserts.
        foreach (['skill_categories', 'specific_skills'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $column = collect(DB::select("SHOW COLUMNS FROM {$table} WHERE Field = 'id'"))->first();
            if ($column && ! str_contains(strtolower((string) $column->Extra), 'auto_increment')) {
                DB::statement("ALTER TABLE {$table} MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT");
            }
        }

        if (Schema::hasTable('skill_categories')) {
            $hasIndex = collect(DB::select('SHOW INDEX FROM skill_categories'))
                ->contains(fn ($index) => $index->Key_name === 'skill_categories_name_unique');

            if (! $hasIndex) {
                try {
                    Schema::table('skill_categories', function (Blueprint $table) {
                        $table->unique('name');
                    });
                } catch (\Throwable) {
                    // Skip if duplicate entries exist in database
                }
            }
        }

        if (Schema::hasTable('specific_skills')) {
            $hasIndex = collect(DB::select('SHOW INDEX FROM specific_skills'))
                ->contains(fn ($index) => $index->Key_name === 'specific_skills_category_name_unique');

            if (! $hasIndex) {
                try {
                    Schema::table('specific_skills', function (Blueprint $table) {
                        $table->unique(['skill_category_id', 'name'], 'specific_skills_category_name_unique');
                    });
                } catch (\Throwable) {
                    // Skip if duplicate entries exist in database
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('specific_skills')) {
            Schema::table('specific_skills', function (Blueprint $table) {
                $table->dropUnique('specific_skills_category_name_unique');
            });
        }

        if (Schema::hasTable('skill_categories')) {
            Schema::table('skill_categories', function (Blueprint $table) {
                $table->dropUnique(['name']);
            });
        }
    }
};
