<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables whose primary `id` may have lost AUTO_INCREMENT (common after dumps/imports).
     *
     * @var list<string>
     */
    protected array $tables = [
        'migrations',
        'form_submissions',
        'form_custom_options',
        'forms',
        'centres',
        'rooms',
        'users',
        'vendor_employees',
        'skill_categories',
        'specific_skills',
        'skill_gap_assessments',
        'skill_gap_assessment_criterias',
    ];

    public function up(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ($this->tables as $table) {
                $this->ensureIdAutoIncrement($table);
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function down(): void
    {
        // Intentionally blank — removing AUTO_INCREMENT would break inserts again.
    }

    protected function ensureIdAutoIncrement(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id')) {
            return;
        }

        $column = collect(DB::select("SHOW COLUMNS FROM `{$table}` WHERE Field = 'id'"))->first();

        if (! $column) {
            return;
        }

        if (str_contains(strtolower((string) $column->Extra), 'auto_increment')) {
            return;
        }

        $type = strtolower((string) $column->Type);
        $unsigned = str_contains($type, 'unsigned') ? 'UNSIGNED' : '';

        if (str_contains($type, 'bigint')) {
            $sqlType = "BIGINT {$unsigned}";
        } elseif (str_contains($type, 'int')) {
            $sqlType = "INT {$unsigned}";
        } else {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` MODIFY `id` {$sqlType} NOT NULL AUTO_INCREMENT");
    }
};
