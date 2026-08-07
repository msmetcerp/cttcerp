<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Restore AUTO_INCREMENT on integer primary-key `id` columns.
     * Dumps/imports often drop this Extra flag and then inserts fail with:
     * SQLSTATE[HY000]: Field 'id' doesn't have a default value
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $database = DB::getDatabaseName();

            $columns = DB::select(
                'SELECT TABLE_NAME, COLUMN_TYPE, COLUMN_KEY, EXTRA
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = ?
                   AND COLUMN_NAME = ?
                   AND DATA_TYPE IN (?, ?, ?, ?, ?)
                 ORDER BY TABLE_NAME',
                [$database, 'id', 'bigint', 'int', 'mediumint', 'smallint', 'tinyint']
            );

            foreach ($columns as $column) {
                $table = (string) $column->TABLE_NAME;

                if (! Schema::hasTable($table)) {
                    continue;
                }

                if (str_contains(strtolower((string) $column->EXTRA), 'auto_increment')) {
                    continue;
                }

                // Only primary-key style ids (or plain keyed id columns used as PK).
                $key = strtoupper((string) $column->COLUMN_KEY);
                if ($key !== 'PRI' && $key !== '') {
                    // Still attempt if this is the only PK / id used by Laravel.
                }

                $this->ensureIdAutoIncrement($table, (string) $column->COLUMN_TYPE);
            }

            // Explicit list for critical skill-gap / vendor tables (idempotent).
            foreach ([
                'vendor_skill_gap_assignments',
                'vendors',
                'vendor_employees',
                'job_roles',
                'skill_knowledge_banks',
                'assessment_criteria',
                'assessment_criteria_job_role',
                'employees',
                'departments',
                'designations',
                'form_submissions',
                'form_custom_options',
                'forms',
                'users',
                'migrations',
            ] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'id')) {
                    $this->ensureIdAutoIncrement($table);
                }
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function down(): void
    {
        // Intentionally blank — removing AUTO_INCREMENT breaks inserts again.
    }

    protected function ensureIdAutoIncrement(string $table, ?string $columnType = null): void
    {
        $column = collect(DB::select("SHOW COLUMNS FROM `{$table}` WHERE Field = 'id'"))->first();

        if (! $column) {
            return;
        }

        if (str_contains(strtolower((string) $column->Extra), 'auto_increment')) {
            // Still ensure AUTO_INCREMENT counter is ahead of max(id).
            $this->syncAutoIncrementCounter($table);

            return;
        }

        $type = strtolower($columnType ?: (string) $column->Type);
        $unsigned = str_contains($type, 'unsigned') ? 'UNSIGNED' : '';

        if (str_contains($type, 'bigint')) {
            $sqlType = "BIGINT {$unsigned}";
        } elseif (str_contains($type, 'mediumint')) {
            $sqlType = "MEDIUMINT {$unsigned}";
        } elseif (str_contains($type, 'smallint')) {
            $sqlType = "SMALLINT {$unsigned}";
        } elseif (str_contains($type, 'tinyint')) {
            $sqlType = "TINYINT {$unsigned}";
        } elseif (str_contains($type, 'int')) {
            $sqlType = "INT {$unsigned}";
        } else {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` MODIFY `id` {$sqlType} NOT NULL AUTO_INCREMENT");

        $this->syncAutoIncrementCounter($table);
    }

    protected function syncAutoIncrementCounter(string $table): void
    {
        $maxId = (int) (DB::table($table)->max('id') ?? 0);
        $next = max(1, $maxId + 1);

        DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = {$next}");
    }
};
