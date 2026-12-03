<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE = 'transaksi';

    private const CUSTOMER_COLUMN = 'nomor_pelanggan';

    private const NORMAL_INDEX = 'ix_transaksi_nomor_pelanggan';

    public function up(): void
    {
        $connection = DB::connection($this->getConnection());
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Koreksi index transaksi.nomor_pelanggan hanya mendukung MySQL.');
        }

        $database = $connection->getDatabaseName();
        $this->assertColumnContract($connection, $database);
        $this->assertForeignKey($connection, $database);

        $indexes = $this->indexes($connection, $database);
        $unique = [];
        $normal = [];

        foreach ($indexes as $name => $columns) {
            if (($name === self::NORMAL_INDEX || $name === 'uq_transaksi_pelanggan')
                && ! $this->isExactSingleColumnIndex($columns, self::CUSTOMER_COLUMN)) {
                throw new RuntimeException("Index {$name} pada transaksi memiliki definisi yang tidak diharapkan.");
            }

            if (count($columns) === 1
                && $columns[0]->COLUMN_NAME === self::CUSTOMER_COLUMN
                && $columns[0]->SUB_PART === null) {
                if ((int) $columns[0]->NON_UNIQUE === 0) {
                    $unique[$name] = $columns;
                } else {
                    $normal[$name] = $columns;
                }

                continue;
            }

            foreach ($columns as $column) {
                if ($column->COLUMN_NAME === self::CUSTOMER_COLUMN && (int) $column->NON_UNIQUE === 0) {
                    throw new RuntimeException("Unique index {$name} bersifat komposit dan membuat kondisi relasi pelanggan ambigu.");
                }
            }
        }

        if (count($unique) > 1) {
            throw new RuntimeException('Ditemukan lebih dari satu unique index satu kolom pada transaksi.nomor_pelanggan.');
        }

        if (array_key_exists('PRIMARY', $unique)) {
            throw new RuntimeException('nomor_pelanggan menjadi primary key; koreksi index tidak dapat dilakukan otomatis.');
        }

        if ($normal === []) {
            $reservedIndex = $indexes[self::NORMAL_INDEX] ?? null;
            if ($reservedIndex !== null) {
                throw new RuntimeException('Nama index ix_transaksi_nomor_pelanggan sudah digunakan oleh definisi lain.');
            }

            $connection->statement(
                'ALTER TABLE `transaksi` ADD INDEX `'.self::NORMAL_INDEX.'` (`nomor_pelanggan`)'
            );
            $indexes = $this->indexes($connection, $database);
            $normal = $this->matchingIndexes($indexes, false);

            if ($normal === []) {
                throw new RuntimeException('Index biasa transaksi.nomor_pelanggan gagal dibuat atau tidak dapat diverifikasi.');
            }
        }

        if ($unique !== []) {
            $uniqueName = array_key_first($unique);
            $connection->statement(
                'ALTER TABLE `transaksi` DROP INDEX '.$this->quoteIdentifier($uniqueName)
            );
        }

        $this->assertForeignKey($connection, $database);
        $indexes = $this->indexes($connection, $database);
        if ($this->matchingIndexes($indexes, true) !== []) {
            throw new RuntimeException('Unique index transaksi.nomor_pelanggan masih ada setelah koreksi.');
        }
        if ($this->matchingIndexes($indexes, false) === []) {
            throw new RuntimeException('Index biasa transaksi.nomor_pelanggan tidak tersedia setelah koreksi.');
        }
    }

    public function down(): void
    {
        // Restoring uniqueness would reject valid one-to-many transaction data.
    }

    private function assertColumnContract(object $connection, string $database): void
    {
        $columns = $connection->select(
            'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND (
                 (TABLE_NAME = ? AND COLUMN_NAME = ?) OR
                 (TABLE_NAME = ? AND COLUMN_NAME = ?)
             )',
            [$database, 'transaksi', self::CUSTOMER_COLUMN, 'pelanggan', self::CUSTOMER_COLUMN],
        );
        $actual = [];
        foreach ($columns as $column) {
            $actual[$column->TABLE_NAME.'.'.$column->COLUMN_NAME] = $column;
        }

        foreach (['transaksi', 'pelanggan'] as $table) {
            $column = $actual[$table.'.'.self::CUSTOMER_COLUMN] ?? null;
            if (! $column || strtolower($column->COLUMN_TYPE) !== 'bigint unsigned') {
                throw new RuntimeException("{$table}.nomor_pelanggan harus BIGINT UNSIGNED sebelum koreksi index.");
            }
        }

        if ($actual['transaksi.'.self::CUSTOMER_COLUMN]->IS_NULLABLE !== 'NO'
            || $actual['pelanggan.'.self::CUSTOMER_COLUMN]->IS_NULLABLE !== 'NO') {
            throw new RuntimeException('Kolom nomor_pelanggan harus NOT NULL pada transaksi dan pelanggan.');
        }
    }

    private function assertForeignKey(object $connection, string $database): void
    {
        $rows = $connection->select(
            'SELECT kcu.CONSTRAINT_NAME, kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME,
                    kcu.REFERENCED_COLUMN_NAME, rc.DELETE_RULE, rc.UPDATE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE AS kcu
             INNER JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS AS rc
                 ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
                 AND rc.TABLE_NAME = kcu.TABLE_NAME
                 AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             WHERE kcu.CONSTRAINT_SCHEMA = ? AND kcu.TABLE_NAME = ?
               AND kcu.COLUMN_NAME = ? AND kcu.REFERENCED_TABLE_NAME IS NOT NULL',
            [$database, self::TABLE, self::CUSTOMER_COLUMN],
        );

        if (count($rows) !== 1) {
            throw new RuntimeException('Foreign key transaksi.nomor_pelanggan harus tepat satu dan tidak ambigu.');
        }

        $foreignKey = $rows[0];
        if ($foreignKey->REFERENCED_TABLE_NAME !== 'pelanggan'
            || $foreignKey->REFERENCED_COLUMN_NAME !== self::CUSTOMER_COLUMN
            || strtoupper($foreignKey->DELETE_RULE) !== 'RESTRICT'
            || strtoupper($foreignKey->UPDATE_RULE) !== 'RESTRICT') {
            throw new RuntimeException(
                'Foreign key transaksi.nomor_pelanggan harus merujuk pelanggan.nomor_pelanggan dengan ON DELETE RESTRICT dan ON UPDATE RESTRICT.'
            );
        }
    }

    /**
     * @return array<string, list<object>>
     */
    private function indexes(object $connection, string $database): array
    {
        $rows = $connection->select(
            'SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             ORDER BY INDEX_NAME, SEQ_IN_INDEX',
            [$database, self::TABLE],
        );

        $indexes = [];
        foreach ($rows as $row) {
            $indexes[$row->INDEX_NAME][] = $row;
        }

        return $indexes;
    }

    /**
     * @param  array<string, list<object>>  $indexes
     * @return array<string, list<object>>
     */
    private function matchingIndexes(array $indexes, bool $unique): array
    {
        $matches = [];
        foreach ($indexes as $name => $columns) {
            if ($this->isExactSingleColumnIndex($columns, self::CUSTOMER_COLUMN)
                && (int) $columns[0]->NON_UNIQUE === ($unique ? 0 : 1)) {
                $matches[$name] = $columns;
            }
        }

        return $matches;
    }

    /**
     * @param  list<object>  $columns
     */
    private function isExactSingleColumnIndex(array $columns, string $column): bool
    {
        return count($columns) === 1
            && $columns[0]->COLUMN_NAME === $column
            && $columns[0]->SUB_PART === null;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
};
