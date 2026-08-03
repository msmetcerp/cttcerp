<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vendor_employees')) {
            return;
        }

        $column = collect(DB::select('SHOW COLUMNS FROM vendor_employees WHERE Field = ?', ['id']))->first();

        if (! $column) {
            return;
        }

        if (str_contains(strtolower((string) $column->Extra), 'auto_increment')) {
            return;
        }

        DB::statement('ALTER TABLE vendor_employees MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    public function down(): void
    {
        // Intentionally left blank — removing AUTO_INCREMENT would break inserts again.
    }
};
