<?php

namespace App\Support\Database;

use Illuminate\Database\Connection;
use RuntimeException;

final class AzharilaundryBaselineSchema
{
    public static function createMissingTables(Connection $connection): void
    {
        if (AzharilaundrySchemaContract::hasBaselineMarker($connection)) {
            throw new RuntimeException(
                'Baseline schema otomatis dinonaktifkan agar tidak membuat struktur database lama. Impor SQL database final Azharilaundry (14 tabel domain + migrations) terlebih dahulu.'
            );
        }

        AzharilaundrySchemaContract::assertExistingSchema($connection);
    }
}
