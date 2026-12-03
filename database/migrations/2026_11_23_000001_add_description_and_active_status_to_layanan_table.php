<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection($this->getConnection());
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Migration metadata layanan hanya mendukung MySQL.');
        }

        if (! $connection->getSchemaBuilder()->hasTable('layanan')) {
            throw new RuntimeException('Tabel layanan belum tersedia untuk menambahkan deskripsi dan status aktif.');
        }

        $columns = $this->columns($connection);
        $hasDescription = array_key_exists('deskripsi_layanan', $columns);
        $hasActiveStatus = array_key_exists('status_layanan_aktif', $columns);

        if ($hasDescription !== $hasActiveStatus) {
            throw new RuntimeException('Schema layanan mismatch: deskripsi_layanan dan status_layanan_aktif harus tersedia bersama-sama.');
        }

        if ($hasDescription) {
            $this->assertColumnDefinitions($columns);

            return;
        }

        $connection->getSchemaBuilder()->table('layanan', function (Blueprint $table): void {
            $table->text('deskripsi_layanan')->nullable();
            $table->boolean('status_layanan_aktif')->default(true);
        });

        $this->assertColumnDefinitions($this->columns($connection));
    }

    /**
     * @return array<string, object>
     */
    private function columns(Connection $connection): array
    {
        $rows = $connection->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME IN (?, ?)',
            [$connection->getDatabaseName(), 'layanan', 'deskripsi_layanan', 'status_layanan_aktif'],
        );

        $columns = [];
        foreach ($rows as $row) {
            $columns[$row->COLUMN_NAME] = $row;
        }

        return $columns;
    }

    /**
     * @param  array<string, object>  $columns
     */
    private function assertColumnDefinitions(array $columns): void
    {
        $description = $columns['deskripsi_layanan'] ?? null;
        $activeStatus = $columns['status_layanan_aktif'] ?? null;

        if (! $description
            || strtolower($description->COLUMN_TYPE) !== 'text'
            || $description->IS_NULLABLE !== 'YES') {
            throw new RuntimeException('Schema layanan mismatch: deskripsi_layanan harus TEXT NULL.');
        }

        if (! $activeStatus
            || strtolower($activeStatus->COLUMN_TYPE) !== 'tinyint(1)'
            || $activeStatus->IS_NULLABLE !== 'NO'
            || (string) $activeStatus->COLUMN_DEFAULT !== '1') {
            throw new RuntimeException('Schema layanan mismatch: status_layanan_aktif harus TINYINT(1) NOT NULL DEFAULT 1.');
        }
    }

    public function down(): void
    {
        // Service metadata is retained to avoid removing operational data on rollback.
    }
};
