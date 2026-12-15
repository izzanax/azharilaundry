<?php

namespace App\Console\Commands;

use App\Support\Database\AzharilaundrySchemaContract;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class AzharilaundryMigrate extends Command
{
    protected $signature = 'azharilaundry:migrate {--disposable : Require a disposable database name for isolated test runs} {--allow-operational : Explicitly allow the local azharilaundry database for the customer index migration} {--only-token-reset-cleanup : Run only the approved token reset cleanup migration} {--only-customer-index : Run only the approved customer index migration}';

    protected $description = 'Run the approved Azharilaundry migrations with preflight and a MySQL advisory lock.';

    private const LOCK_NAME = 'azharilaundry:migrate:v1';

    private const TOKEN_RESET_TABLE = 'token_reset_kata_sandi';

    private const TOKEN_RESET_MIGRATION = '2026_12_05_000001_drop_token_reset_kata_sandi_table';

    private const CUSTOMER_INDEX_MIGRATION = '2026_11_26_000001_make_transaksi_customer_index_non_unique';

    public function handle(): int
    {
        $connectionName = (string) config('database.default');
        $connection = DB::connection($connectionName);
        $this->assertTargetIdentity($connection);
        $onlyTokenResetCleanup = (bool) $this->option('only-token-reset-cleanup');
        $onlyCustomerIndex = (bool) $this->option('only-customer-index');

        if ($this->option('allow-operational') && ! $onlyCustomerIndex) {
            throw new RuntimeException('--allow-operational hanya dapat digunakan bersama --only-customer-index.');
        }

        if ($onlyTokenResetCleanup && $onlyCustomerIndex) {
            throw new RuntimeException('Pilih hanya satu jalur migration khusus dalam satu pemanggilan.');
        }

        if ($onlyTokenResetCleanup) {
            $this->assertLocalTokenCleanupTarget($connection);
        } elseif ($onlyCustomerIndex) {
            $this->assertLocalCustomerIndexTarget($connection);
        }

        $lock = $connection->selectOne('SELECT GET_LOCK(?, 10) AS acquired', [self::LOCK_NAME]);
        if ((int) ($lock->acquired ?? 0) !== 1) {
            throw new RuntimeException('Gagal memperoleh advisory lock migration Azharilaundry dalam 10 detik.');
        }

        $migrationError = null;
        try {
            if ($onlyTokenResetCleanup) {
                $this->runOnlyTokenResetCleanup($connection, $connectionName);
            } elseif ($onlyCustomerIndex) {
                $this->runOnlyCustomerIndexMigration($connection, $connectionName);
            } else {
                $this->runNormalMigrations($connection, $connectionName);
            }
        } catch (Throwable $exception) {
            $migrationError = $exception;
        }

        try {
            $released = $connection->selectOne('SELECT RELEASE_LOCK(?) AS released', [self::LOCK_NAME]);
            if ((int) ($released->released ?? 0) !== 1) {
                throw new RuntimeException('Advisory lock migration Azharilaundry tidak dapat dilepaskan.');
            }
        } catch (Throwable $releaseError) {
            if ($migrationError !== null) {
                throw new RuntimeException(
                    'Migration gagal dan advisory lock juga tidak dapat dilepaskan: '.$releaseError->getMessage(),
                    previous: $migrationError,
                );
            }

            throw $releaseError;
        }

        if ($migrationError !== null) {
            throw $migrationError;
        }

        return self::SUCCESS;
    }

    private function runNormalMigrations(Connection $connection, string $connectionName): void
    {
        $this->ensureMigrationRepository($connection);
        $repository = $this->laravel->make('migration.repository');
        $repository->setSource($connectionName);
        $ran = $repository->getRan();
        $this->assertMigrationNamesFitRepository();
        $this->assertFrameworkMigrationState($connectionName, $ran);
        $schemaAlreadyExists = AzharilaundrySchemaContract::prepareBaseline($connection, $ran);
        if ($schemaAlreadyExists) {
            $this->assertLayananMigrationState($connectionName);
            $repository->log('2026_11_22_000000_adopt_existing_azharilaundry_schema', ((int) $connection->table('migrations')->max('batch')) + 1);
            AzharilaundrySchemaContract::assertExistingSchema($connection);
            $this->info('Schema QC-2 existing terverifikasi; ledger baseline diadopsi tanpa menjalankan migration legacy.');
            return;
        }

        $migrator = $this->laravel->make('migrator');
        $pdo = $connection->getPdo();
        $migrator->usingConnection($connectionName, function () use ($migrator, $connectionName, $pdo): void {
            $migrator->run($this->migrationPaths(), ['step' => false]);

            $this->assertConnectionUnchanged($connectionName, $pdo);
        });

        AzharilaundrySchemaContract::assertExistingSchema($connection);
        if (! in_array('2026_11_22_000000_adopt_existing_azharilaundry_schema', $repository->getRan(), true)) {
            throw new RuntimeException('Baseline Azharilaundry belum tercatat setelah migrator selesai.');
        }
        AzharilaundrySchemaContract::finishBaseline($connection);
        $this->info('Migration Azharilaundry selesai dan schema terverifikasi.');
    }

    private function runOnlyTokenResetCleanup(Connection $connection, string $connectionName): void
    {
        $schema = $connection->getSchemaBuilder();
        if (! $schema->hasTable('migrations')) {
            throw new RuntimeException('Jalur khusus mensyaratkan tabel migrations yang sudah tersedia; tidak ada tabel yang dibuat.');
        }

        $this->assertMigrationRepository($connection);
        if (AzharilaundrySchemaContract::hasBaselineMarker($connection)) {
            throw new RuntimeException('Penanda baseline masih ada; jalur khusus tidak membuat, mengubah, atau menghapus penanda tersebut.');
        }

        $missingDomainTables = array_values(array_filter(
            AzharilaundrySchemaContract::tableNames(),
            static fn (string $table): bool => ! $schema->hasTable($table),
        ));
        if ($missingDomainTables !== []) {
            throw new RuntimeException(
                'Tabel domain Azharilaundry wajib tersedia sebelum cleanup: '.implode(', ', $missingDomainTables).'.'
            );
        }

        $repository = $this->laravel->make('migration.repository');
        $repository->setSource($connectionName);
        $ran = $repository->getRan();
        $migrationPath = database_path('migrations/azharilaundry/'.self::TOKEN_RESET_MIGRATION.'.php');
        if (! is_file($migrationPath)) {
            throw new RuntimeException('File migration khusus penghapusan token reset tidak ditemukan.');
        }
        if (strlen(self::TOKEN_RESET_MIGRATION) > 100) {
            throw new RuntimeException('Nama migration khusus melebihi batas 100 karakter repository migrations.');
        }

        $targetExists = $schema->hasTable(self::TOKEN_RESET_TABLE);
        if (in_array(self::TOKEN_RESET_MIGRATION, $ran, true)) {
            if ($targetExists) {
                throw new RuntimeException(
                    'Migration cleanup sudah tercatat tetapi tabel token_reset_kata_sandi masih ada; tidak ada perubahan yang dilakukan.'
                );
            }

            $this->info('Migration cleanup sudah tercatat dan tabel target tidak ada; tidak dijalankan ulang.');

            return;
        }

        if ($this->foreignKeysInvolvingTokenResetTable($connection) !== []) {
            throw new RuntimeException('Foreign key ditemukan pada atau menuju tabel token_reset_kata_sandi; cleanup dibatalkan.');
        }

        if ($targetExists && (int) $connection->table(self::TOKEN_RESET_TABLE)->count() !== 0) {
            throw new RuntimeException(
                'Tabel token_reset_kata_sandi berisi data; cleanup ditolak tanpa perubahan database.'
            );
        }

        $before = $this->captureCleanupState($connection);
        $migrator = $this->laravel->make('migrator');
        $pdo = $connection->getPdo();
        $migrator->usingConnection($connectionName, function () use ($migrator, $connectionName, $pdo, $migrationPath): void {
            $migrator->run([$migrationPath], ['step' => false]);

            $this->assertConnectionUnchanged($connectionName, $pdo);
        });

        $after = $this->captureCleanupState($connection);
        $this->verifyCleanupState($before, $after, $targetExists);

        if ($schema->hasTable(self::TOKEN_RESET_TABLE)) {
            throw new RuntimeException('Verifikasi gagal: tabel token_reset_kata_sandi masih tersedia setelah migration.');
        }

        $this->assertConnectionUnchanged($connectionName, $pdo);
        $this->info('Migration khusus token reset selesai; hanya target yang dihapus dan seluruh pemeriksaan pascamigrasi lulus.');
    }

    private function runOnlyCustomerIndexMigration(Connection $connection, string $connectionName): void
    {
        $schema = $connection->getSchemaBuilder();
        if (! $schema->hasTable('migrations')) {
            throw new RuntimeException('Jalur indeks pelanggan mensyaratkan tabel migrations yang sudah tersedia.');
        }

        $this->assertMigrationRepository($connection);
        if (AzharilaundrySchemaContract::hasBaselineMarker($connection)) {
            throw new RuntimeException('Penanda baseline masih ada; jalur indeks pelanggan dibatalkan.');
        }

        foreach (['pelanggan', 'transaksi'] as $table) {
            if (! $schema->hasTable($table)) {
                throw new RuntimeException("Tabel {$table} tidak tersedia; jalur indeks pelanggan dibatalkan.");
            }
        }

        $this->assertCustomerIndexColumns($connection);
        $this->assertCustomerIndexForeignKey($connection);

        $migrationPath = database_path('migrations/'.self::CUSTOMER_INDEX_MIGRATION.'.php');
        if (! is_file($migrationPath)) {
            throw new RuntimeException('File migration indeks pelanggan tidak ditemukan.');
        }
        if (strlen(self::CUSTOMER_INDEX_MIGRATION) > 100) {
            throw new RuntimeException('Nama migration indeks pelanggan melebihi batas 100 karakter repository migrations.');
        }

        $repository = $this->laravel->make('migration.repository');
        $repository->setSource($connectionName);
        $beforeRows = $this->migrationRows($connection);
        $targetRows = array_values(array_filter(
            $beforeRows,
            static fn (array $row): bool => $row[1] === self::CUSTOMER_INDEX_MIGRATION,
        ));
        if (count($targetRows) > 1) {
            throw new RuntimeException('Migration indeks pelanggan tercatat lebih dari sekali; tidak ada perubahan yang dilakukan.');
        }
        if ($targetRows !== []) {
            $this->assertCustomerIndexReady($connection);
            $this->info('Migration indeks pelanggan sudah tercatat dan index telah diverifikasi; tidak dijalankan ulang.');

            return;
        }

        $before = [
            'tables' => $this->baseTableNames($connection),
            'customer_count' => (int) $connection->table('pelanggan')->count(),
            'transaction_count' => (int) $connection->table('transaksi')->count(),
            'foreign_keys' => $this->allForeignKeys($connection),
            'migration_table' => $this->migrationRepositoryStructure($connection),
            'migration_rows' => $beforeRows,
        ];

        $migrator = $this->laravel->make('migrator');
        $pdo = $connection->getPdo();
        $migrator->usingConnection($connectionName, function () use ($migrator, $connectionName, $pdo, $migrationPath): void {
            $migrator->run([$migrationPath], ['step' => false]);

            $this->assertConnectionUnchanged($connectionName, $pdo);
        });

        $after = [
            'tables' => $this->baseTableNames($connection),
            'customer_count' => (int) $connection->table('pelanggan')->count(),
            'transaction_count' => (int) $connection->table('transaksi')->count(),
            'foreign_keys' => $this->allForeignKeys($connection),
            'migration_table' => $this->migrationRepositoryStructure($connection),
            'migration_rows' => $this->migrationRows($connection),
        ];
        if ($before['tables'] !== $after['tables']
            || $before['customer_count'] !== $after['customer_count']
            || $before['transaction_count'] !== $after['transaction_count']
            || $before['foreign_keys'] !== $after['foreign_keys']
            || $before['migration_table'] !== $after['migration_table']) {
            throw new RuntimeException('Verifikasi gagal: tabel, data, foreign key, atau struktur migrations berubah di luar target index.');
        }

        $preservedRows = array_values(array_filter(
            $after['migration_rows'],
            static fn (array $row): bool => $row[1] !== self::CUSTOMER_INDEX_MIGRATION,
        ));
        $addedRows = array_values(array_filter(
            $after['migration_rows'],
            static fn (array $row): bool => $row[1] === self::CUSTOMER_INDEX_MIGRATION,
        ));
        if ($preservedRows !== $before['migration_rows']
            || count($addedRows) !== 1
            || count($after['migration_rows']) !== count($before['migration_rows']) + 1) {
            throw new RuntimeException('Verifikasi gagal: catatan migration lama harus tetap identik dan hanya satu migration indeks pelanggan boleh ditambahkan.');
        }

        $this->assertCustomerIndexReady($connection);
        $this->assertConnectionUnchanged($connectionName, $pdo);
        $this->info('Migration indeks pelanggan selesai; hanya index target yang dikoreksi dan foreign key serta data tetap terverifikasi.');
    }

    private function assertLocalCustomerIndexTarget(Connection $connection): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Jalur indeks pelanggan khusus hanya diizinkan pada environment local atau testing.');
        }

        $host = strtolower((string) $connection->getConfig('host'));
        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new RuntimeException('Jalur indeks pelanggan khusus hanya diizinkan untuk koneksi MySQL loopback lokal.');
        }

        $identity = $connection->selectOne('SELECT @@hostname AS server_host, @@port AS server_port');
        $localHostname = gethostname();
        $configuredPort = (int) $connection->getConfig('port');
        if (! $identity
            || ! is_string($localHostname)
            || strtolower(rtrim((string) $identity->server_host, '.')) !== strtolower(rtrim($localHostname, '.'))
            || $configuredPort < 1
            || (int) $identity->server_port !== $configuredPort) {
            throw new RuntimeException('Host dan port koneksi MySQL tidak sesuai dengan server lokal yang diverifikasi.');
        }

        $database = strtolower($connection->getDatabaseName());
        if (str_starts_with($database, 'azharilaundry_disposable') || str_starts_with($database, 'azl_uji_qc2_')) {
            if ($this->option('allow-operational')) {
                throw new RuntimeException('--allow-operational tidak dapat digunakan untuk database disposable.');
            }
            if (! $this->option('disposable')) {
                throw new RuntimeException('Database disposable hanya dapat dipakai bersama opsi --disposable.');
            }

            return;
        }

        if ($this->option('disposable')
            || ! app()->environment('local')
            || $database !== 'azharilaundry') {
            throw new RuntimeException('Jalur indeks pelanggan hanya menerima database azharilaundry lokal dengan --allow-operational atau database disposable dengan --disposable.');
        }

        if (! $this->option('allow-operational')) {
            throw new RuntimeException('Database operasional azharilaundry memerlukan persetujuan eksplisit --allow-operational.');
        }
    }

    private function assertCustomerIndexColumns(Connection $connection): void
    {
        $columns = $connection->select(
            'SELECT TABLE_NAME, COLUMN_TYPE, IS_NULLABLE
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = ? AND TABLE_NAME IN (?, ?)',
            [$connection->getDatabaseName(), 'nomor_pelanggan', 'pelanggan', 'transaksi'],
        );
        $actual = [];
        foreach ($columns as $column) {
            $actual[$column->TABLE_NAME] = $column;
        }

        foreach (['pelanggan', 'transaksi'] as $table) {
            $column = $actual[$table] ?? null;
            if (! $column
                || strtolower($column->COLUMN_TYPE) !== 'bigint unsigned'
                || $column->IS_NULLABLE !== 'NO') {
                throw new RuntimeException("{$table}.nomor_pelanggan harus BIGINT UNSIGNED NOT NULL sebelum koreksi index.");
            }
        }
    }

    private function assertCustomerIndexForeignKey(Connection $connection): void
    {
        $rows = $connection->select(
            'SELECT k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME,
                    k.REFERENCED_COLUMN_NAME, r.DELETE_RULE, r.UPDATE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
             JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
              AND r.TABLE_NAME = k.TABLE_NAME
              AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             WHERE k.CONSTRAINT_SCHEMA = ? AND k.TABLE_NAME = ?
               AND k.COLUMN_NAME = ? AND k.REFERENCED_TABLE_NAME IS NOT NULL',
            [$connection->getDatabaseName(), 'transaksi', 'nomor_pelanggan'],
        );
        if (count($rows) !== 1
            || $rows[0]->COLUMN_NAME !== 'nomor_pelanggan'
            || $rows[0]->REFERENCED_TABLE_NAME !== 'pelanggan'
            || $rows[0]->REFERENCED_COLUMN_NAME !== 'nomor_pelanggan'
            || strtoupper($rows[0]->DELETE_RULE) !== 'RESTRICT'
            || strtoupper($rows[0]->UPDATE_RULE) !== 'RESTRICT') {
            throw new RuntimeException(
                'Foreign key transaksi.nomor_pelanggan harus tepat satu dan merujuk pelanggan.nomor_pelanggan dengan RESTRICT/RESTRICT.'
            );
        }
    }

    private function assertCustomerIndexReady(Connection $connection): void
    {
        $rows = $connection->select(
            'SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             ORDER BY INDEX_NAME, SEQ_IN_INDEX',
            [$connection->getDatabaseName(), 'transaksi'],
        );
        $indexes = [];
        foreach ($rows as $row) {
            $indexes[$row->INDEX_NAME][] = $row;
        }

        $normalIndexFound = false;
        foreach ($indexes as $name => $columns) {
            $isExactCustomerIndex = count($columns) === 1
                && $columns[0]->COLUMN_NAME === 'nomor_pelanggan'
                && $columns[0]->SUB_PART === null;
            if ($name === 'uq_transaksi_pelanggan'
                || ($name === 'ix_transaksi_nomor_pelanggan'
                    && (! $isExactCustomerIndex || (int) $columns[0]->NON_UNIQUE !== 1))) {
                throw new RuntimeException('Migration indeks tercatat, tetapi definisi index pelanggan tidak sesuai.');
            }

            foreach ($columns as $column) {
                if ($column->COLUMN_NAME === 'nomor_pelanggan' && (int) $column->NON_UNIQUE === 0) {
                    throw new RuntimeException('Migration indeks tercatat, tetapi unique index masih membatasi transaksi per pelanggan.');
                }
            }

            if ($isExactCustomerIndex && (int) $columns[0]->NON_UNIQUE === 1) {
                $normalIndexFound = true;
            }
        }

        if (! $normalIndexFound) {
            throw new RuntimeException('Migration indeks tercatat, tetapi index biasa satu kolom nomor_pelanggan tidak tersedia.');
        }
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function allForeignKeys(Connection $connection): array
    {
        return $this->normalizeMetadataRows($connection->select(
            'SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME,
                    k.REFERENCED_COLUMN_NAME, r.DELETE_RULE, r.UPDATE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
             JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
              AND r.TABLE_NAME = k.TABLE_NAME
              AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             WHERE k.CONSTRAINT_SCHEMA = ?
               AND k.REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION',
            [$connection->getDatabaseName()],
        ));
    }

    private function assertLocalTokenCleanupTarget(Connection $connection): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Jalur cleanup khusus hanya diizinkan pada environment local atau testing.');
        }

        $host = strtolower((string) $connection->getConfig('host'));
        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new RuntimeException('Jalur cleanup khusus hanya diizinkan untuk koneksi MySQL loopback lokal.');
        }

        $database = strtolower($connection->getDatabaseName());
        $isDisposable = str_starts_with($database, 'azharilaundry_disposable') || str_starts_with($database, 'azl_uji_qc2_');
        if ($isDisposable) {
            if (! $this->option('disposable')) {
                throw new RuntimeException('Database disposable hanya dapat dipakai bersama opsi --disposable.');
            }

            return;
        }

        if (! app()->environment('local') || $database !== 'azharilaundry') {
            throw new RuntimeException(
                'Jalur cleanup lokal hanya menerima database azharilaundry pada APP_ENV=local atau database disposable terverifikasi.'
            );
        }
    }

    /**
     * @return array{
     *     tables: list<string>,
     *     row_counts: array<string, int>,
     *     token_row_count: int|null,
     *     indexes: list<array<int, mixed>>,
     *     foreign_keys: list<array<int, mixed>>,
     *     migration_table: array<string, mixed>,
     *     migration_rows: list<array<int, mixed>>
     * }
     */
    private function captureCleanupState(Connection $connection): array
    {
        $database = $connection->getDatabaseName();
        $tables = $this->baseTableNames($connection);
        $rowCounts = [];
        foreach (array_diff($tables, ['migrations', self::TOKEN_RESET_TABLE]) as $table) {
            $rowCounts[$table] = (int) $connection->table($table)->count();
        }
        ksort($rowCounts);

        $indexRows = $connection->select(
            'SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, COLLATION, SUB_PART, NULLABLE, INDEX_TYPE, EXPRESSION
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME <> ?
             ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX',
            [$database, self::TOKEN_RESET_TABLE],
        );
        $foreignKeyRows = $connection->select(
            'SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.ORDINAL_POSITION,
                    k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.UPDATE_RULE, r.DELETE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
             JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
              AND r.TABLE_NAME = k.TABLE_NAME
              AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             WHERE k.CONSTRAINT_SCHEMA = ? AND k.REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION',
            [$database],
        );

        return [
            'tables' => $tables,
            'row_counts' => $rowCounts,
            'token_row_count' => in_array(self::TOKEN_RESET_TABLE, $tables, true)
                ? (int) $connection->table(self::TOKEN_RESET_TABLE)->count()
                : null,
            'indexes' => $this->normalizeMetadataRows($indexRows),
            'foreign_keys' => $this->normalizeMetadataRows($foreignKeyRows),
            'migration_table' => $this->migrationRepositoryStructure($connection),
            'migration_rows' => $this->migrationRows($connection),
        ];
    }

    private function verifyCleanupState(array $before, array $after, bool $targetExisted): void
    {
        $expectedTables = $targetExisted
            ? array_values(array_diff($before['tables'], [self::TOKEN_RESET_TABLE]))
            : $before['tables'];
        if ($after['tables'] !== $expectedTables) {
            throw new RuntimeException(
                'Verifikasi gagal: daftar tabel sebelum/sesudah tidak sesuai. Sebelum='
                .json_encode($expectedTables, JSON_THROW_ON_ERROR)
                .' Sesudah='.json_encode($after['tables'], JSON_THROW_ON_ERROR)
            );
        }

        foreach (['row_counts', 'indexes', 'foreign_keys', 'migration_table'] as $key) {
            if ($before[$key] !== $after[$key]) {
                throw new RuntimeException(
                    "Verifikasi gagal: {$key} berubah di luar penghapusan target. Sebelum="
                    .json_encode($before[$key], JSON_THROW_ON_ERROR)
                    .' Sesudah='.json_encode($after[$key], JSON_THROW_ON_ERROR)
                );
            }
        }

        $beforeRows = $before['migration_rows'];
        $afterRows = $after['migration_rows'];
        $beforeIds = array_column($beforeRows, 0);
        $afterIds = array_column($afterRows, 0);
        $added = array_values(array_filter(
            $afterRows,
            static fn (array $row): bool => ! in_array($row[0], $beforeIds, true),
        ));
        $removed = array_values(array_filter(
            $beforeRows,
            static fn (array $row): bool => ! in_array($row[0], $afterIds, true),
        ));
        if (count($added) !== 1
            || $added[0][1] !== self::TOKEN_RESET_MIGRATION
            || $removed !== []
            || count($afterRows) !== count($beforeRows) + 1) {
            throw new RuntimeException(
                'Verifikasi gagal: perubahan migration ledger bukan tepat satu catatan cleanup. Sebelum='
                .json_encode($beforeRows, JSON_THROW_ON_ERROR)
                .' Sesudah='.json_encode($afterRows, JSON_THROW_ON_ERROR)
            );
        }
    }

    private function assertConnectionUnchanged(string $connectionName, object $pdo): void
    {
        if (spl_object_id(DB::connection($connectionName)->getPdo()) !== spl_object_id($pdo)) {
            throw new RuntimeException('Koneksi database berubah selama migration.');
        }
    }

    /**
     * @return list<string>
     */
    private function baseTableNames(Connection $connection): array
    {
        $tables = $connection->select(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ? ORDER BY TABLE_NAME',
            [$connection->getDatabaseName(), 'BASE TABLE'],
        );

        return array_map(static fn (object $table): string => $table->TABLE_NAME, $tables);
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function normalizeMetadataRows(array $rows): array
    {
        return array_map(static fn (object $row): array => array_values((array) $row), $rows);
    }

    /**
     * @return array<string, mixed>
     */
    private function migrationRepositoryStructure(Connection $connection): array
    {
        $database = $connection->getDatabaseName();

        return [
            'table' => (array) $connection->selectOne(
                'SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$database, 'migrations'],
            ),
            'columns' => $this->normalizeMetadataRows($connection->select(
                'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA,
                        CHARACTER_SET_NAME, COLLATION_NAME, GENERATION_EXPRESSION
                 FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
                [$database, 'migrations'],
            )),
            'indexes' => $this->normalizeMetadataRows($connection->select(
                'SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, COLLATION, SUB_PART, INDEX_TYPE, EXPRESSION
                 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX',
                [$database, 'migrations'],
            )),
        ];
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function migrationRows(Connection $connection): array
    {
        return $this->normalizeMetadataRows($connection->table('migrations')
            ->orderBy('id')
            ->get(['id', 'migration', 'batch'])
            ->all());
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function foreignKeysInvolvingTokenResetTable(Connection $connection): array
    {
        return $this->normalizeMetadataRows($connection->select(
            'SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE CONSTRAINT_SCHEMA = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL
               AND (TABLE_NAME = ? OR REFERENCED_TABLE_NAME = ?)
             ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION',
            [$connection->getDatabaseName(), self::TOKEN_RESET_TABLE, self::TOKEN_RESET_TABLE],
        ));
    }

    private function assertTargetIdentity(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Migration resmi Azharilaundry hanya berjalan pada MySQL.');
        }

        $identity = $connection->selectOne(
            'SELECT DATABASE() AS database_name, @@hostname AS server_host, @@port AS server_port, VERSION() AS server_version'
        );
        if (! $identity
            || $identity->database_name !== $connection->getDatabaseName()
            || $identity->database_name === '') {
            throw new RuntimeException('Identitas koneksi MySQL tidak dapat diverifikasi.');
        }

        if ($this->option('disposable')
            && ! str_starts_with(strtolower($identity->database_name), 'azharilaundry_disposable')
            && ! str_starts_with(strtolower($identity->database_name), 'azl_uji_qc2_')) {
            throw new RuntimeException('--disposable hanya diizinkan untuk database azharilaundry_disposable* atau azl_uji_qc2_*.');
        }

        if (! preg_match('/^8\./', (string) $identity->server_version)) {
            throw new RuntimeException("Versi MySQL tidak didukung untuk migration Azharilaundry: {$identity->server_version}.");
        }
    }

    private function ensureMigrationRepository(Connection $connection): void
    {
        $table = (string) config('database.migrations.table', 'migrations');
        if ($table !== 'migrations') {
            throw new RuntimeException('Repository migration harus menggunakan tabel migrations.');
        }

        $schema = $connection->getSchemaBuilder();
        if (! $schema->hasTable($table)) {
            $tables = $connection->select(
                'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?',
                [$connection->getDatabaseName(), 'BASE TABLE'],
            );
            if ($tables !== []) {
                throw new RuntimeException('Tabel migrations tidak tersedia pada database yang sudah berisi tabel; tidak menjalankan migrate:install.');
            }

            $schema->create($table, function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';
                $blueprint->charset = 'utf8mb4';
                $blueprint->collation = 'utf8mb4_unicode_ci';
                $blueprint->increments('id');
                $blueprint->string('migration', 100)
                    ->charset('utf8mb4')
                    ->collation('utf8mb4_unicode_ci');
                $blueprint->integer('batch');
            });
        }

        $this->assertMigrationRepository($connection);
    }

    private function assertMigrationRepository(Connection $connection): void
    {
        $database = $connection->getDatabaseName();
        $table = $connection->selectOne(
            'SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, 'migrations'],
        );
        $columns = $connection->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, EXTRA, CHARACTER_SET_NAME, COLLATION_NAME
             FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$database, 'migrations'],
        );
        $primary = $connection->select(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? ORDER BY ORDINAL_POSITION',
            [$database, 'migrations', 'PRIMARY'],
        );
        $byName = [];
        foreach ($columns as $column) {
            $byName[$column->COLUMN_NAME] = $column;
        }

        $id = $byName['id'] ?? null;
        $migration = $byName['migration'] ?? null;
        $batch = $byName['batch'] ?? null;
        $columnNames = array_keys($byName);
        sort($columnNames);

        if (! $table
            || strtoupper((string) $table->ENGINE) !== 'INNODB'
            || $table->TABLE_COLLATION !== 'utf8mb4_unicode_ci'
            || $columnNames !== ['batch', 'id', 'migration']
            || ! $id
            || strtolower($id->COLUMN_TYPE) !== 'int unsigned'
            || $id->IS_NULLABLE !== 'NO'
            || ! str_contains(strtolower($id->EXTRA), 'auto_increment')
            || ! $migration
            || strtolower($migration->COLUMN_TYPE) !== 'varchar(100)'
            || $migration->IS_NULLABLE !== 'NO'
            || $migration->CHARACTER_SET_NAME !== 'utf8mb4'
            || $migration->COLLATION_NAME !== 'utf8mb4_unicode_ci'
            || ! $batch
            || strtolower($batch->COLUMN_TYPE) !== 'int'
            || $batch->IS_NULLABLE !== 'NO'
            || array_map(static fn (object $row): string => $row->COLUMN_NAME, $primary) !== ['id']) {
            throw new RuntimeException('Struktur repository migrations tidak sesuai kontrak; tidak ada perubahan otomatis yang dilakukan.');
        }
    }

    private function assertMigrationNamesFitRepository(): void
    {
        $migrator = $this->laravel->make('migrator');
        foreach ($migrator->getMigrationFiles($this->migrationPaths()) as $path) {
            $name = $migrator->getMigrationName($path);
            if (strlen($name) > 100) {
                throw new RuntimeException("Nama migration {$name} melebihi batas 100 karakter.");
            }
        }
    }

    private function assertFrameworkMigrationState(string $connectionName, array $ran): void
    {
        $migrations = [
            '0001_01_01_000001_create_cache_table' => ['cache', 'cache_locks'],
            '0001_01_01_000002_create_jobs_table' => ['jobs', 'job_batches', 'failed_jobs'],
        ];
        $schema = Schema::connection($connectionName);
        if (config('session.driver') === 'database'
            && ! $schema->hasTable((string) config('session.table', 'sessions'))) {
            throw new RuntimeException(
                'SESSION_DRIVER=database memerlukan tabel sessions; migration users yang membuat tabel ini dikecualikan dari jalur resmi.'
            );
        }

        foreach ($migrations as $migration => $tables) {
            $file = database_path('migrations/'.$migration.'.php');
            $enabled = $migration === '0001_01_01_000001_create_cache_table'
                ? config('cache.default') === 'database'
                : config('queue.default') === 'database';
            if (! $enabled) {
                continue;
            }

            $present = array_map($schema->hasTable(...), $tables);
            if (in_array($migration, $ran, true)) {
                if (in_array(false, $present, true)) {
                    throw new RuntimeException("Migration {$migration} tercatat tetapi tabel keluarannya tidak lengkap.");
                }
            } elseif (in_array(true, $present, true)) {
                throw new RuntimeException("Migration {$migration} belum tercatat tetapi sebagian tabel keluarannya sudah ada.");
            }

            if (! is_file($file)) {
                throw new RuntimeException("File migration bawaan tidak ditemukan: {$migration}.");
            }
        }
    }

    private function assertLayananMigrationState(string $connectionName): void
    {
        $connection = DB::connection($connectionName);
        if (! $connection->getSchemaBuilder()->hasTable('layanan')) {
            throw new RuntimeException('Tabel layanan tidak ditemukan; schema existing tidak dapat diadopsi.');
        }

        $columns = $connection->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME IN (?, ?)',
            [$connection->getDatabaseName(), 'layanan', 'deskripsi_layanan', 'status_layanan_aktif'],
        );
        $actual = [];
        foreach ($columns as $column) {
            $actual[$column->COLUMN_NAME] = $column;
        }

        if (count($actual) !== 2) {
            throw new RuntimeException('Schema layanan mismatch: deskripsi_layanan dan status_layanan_aktif harus tersedia bersama-sama.');
        }

        if (strtolower($actual['deskripsi_layanan']->COLUMN_TYPE) !== 'text'
            || $actual['deskripsi_layanan']->IS_NULLABLE !== 'YES'
            || strtolower($actual['status_layanan_aktif']->COLUMN_TYPE) !== 'tinyint(1)'
            || $actual['status_layanan_aktif']->IS_NULLABLE !== 'NO'
            || (string) $actual['status_layanan_aktif']->COLUMN_DEFAULT !== '1') {
            throw new RuntimeException('Schema layanan mismatch: tipe/nullability/default kolom tidak sesuai dump SQL.');
        }
    }

    /**
     * @return list<string>
     */
    private function migrationPaths(): array
    {
        $paths = [
            database_path('migrations/2026_11_22_000000_adopt_existing_azharilaundry_schema.php'),
            database_path('migrations/2026_11_23_000001_add_description_and_active_status_to_layanan_table.php'),
            database_path('migrations/2026_11_26_000001_make_transaksi_customer_index_non_unique.php'),
            database_path('migrations/azharilaundry/2026_12_05_000001_drop_token_reset_kata_sandi_table.php'),
        ];

        if (config('cache.default') === 'database') {
            $paths[] = database_path('migrations/0001_01_01_000001_create_cache_table.php');
        }
        if (config('queue.default') === 'database') {
            $paths[] = database_path('migrations/0001_01_01_000002_create_jobs_table.php');
        }

        foreach ($paths as $path) {
            if (! is_file($path)) {
                throw new RuntimeException("Migration resmi tidak ditemukan: {$path}.");
            }
        }

        return $paths;
    }
}
