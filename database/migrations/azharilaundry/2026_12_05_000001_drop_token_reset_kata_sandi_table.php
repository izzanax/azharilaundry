<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection($this->getConnection());
        $schema = $connection->getSchemaBuilder();
        $table = 'token_reset_kata_sandi';

        if (! $schema->hasTable($table)) {
            return;
        }

        $recordCount = (int) $connection->table($table)->count();
        if ($recordCount !== 0) {
            throw new RuntimeException(
                "Migration cleanup ditolak: {$table} berisi {$recordCount} record; tidak ada perubahan yang dilakukan."
            );
        }

        $foreignKeys = $connection->select(
            'SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE CONSTRAINT_SCHEMA = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL
               AND (TABLE_NAME = ? OR REFERENCED_TABLE_NAME = ?)',
            [$connection->getDatabaseName(), $table, $table],
        );
        if ($foreignKeys !== []) {
            throw new RuntimeException(
                "Migration cleanup ditolak: foreign key terkait ditemukan pada {$table}; tidak ada perubahan yang dilakukan."
            );
        }

        $schema->drop($table);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration ini irreversible: tabel token_reset_kata_sandi dan data lamanya tidak dapat dipulihkan melalui rollback.'
        );
    }
};
