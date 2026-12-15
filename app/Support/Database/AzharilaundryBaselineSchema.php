<?php

namespace App\Support\Database;

use Illuminate\Database\Connection;
use RuntimeException;

final class AzharilaundryBaselineSchema
{
    public static function createMissingTables(Connection $connection): void
    {
        if (! AzharilaundrySchemaContract::hasBaselineMarker($connection)) {
            AzharilaundrySchemaContract::assertExistingSchema($connection);
            return;
        }

        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('QC-2 baseline Azharilaundry hanya dapat dibuat pada MySQL.');
        }

        $sqlPath = base_path('docs/database/qc2/01_schema_12_tabel_candidate.sql');
        if (! is_file($sqlPath)) {
            throw new RuntimeException('DDL QC-2 tidak ditemukan: '.$sqlPath);
        }

        $sql = file_get_contents($sqlPath);
        if (! is_string($sql) || trim($sql) === '') {
            throw new RuntimeException('DDL QC-2 kosong atau tidak dapat dibaca.');
        }

        $connection->unprepared($sql);
        AzharilaundrySchemaContract::finishBaseline($connection);
        AzharilaundrySchemaContract::assertExistingSchema($connection);
    }
}
