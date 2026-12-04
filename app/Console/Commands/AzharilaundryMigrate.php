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
    protected $signature = 'azharilaundry:migrate {--disposable : Require a disposable database name for isolated test runs}';

    protected $description = 'Run the approved Azharilaundry migrations with preflight and a MySQL advisory lock.';

    private const LOCK_NAME = 'azharilaundry:migrate:v1';

    public function handle(): int
    {
        $connectionName = (string) config('database.default');
        $connection = DB::connection($connectionName);
        $this->assertTargetIdentity($connection);

        $lock = $connection->selectOne('SELECT GET_LOCK(?, 10) AS acquired', [self::LOCK_NAME]);
        if ((int) ($lock->acquired ?? 0) !== 1) {
            throw new RuntimeException('Gagal memperoleh advisory lock migration Azharilaundry dalam 10 detik.');
        }

        $migrationError = null;
        try {
            $this->ensureMigrationRepository($connection);
            $repository = $this->laravel->make('migration.repository');
            $repository->setSource($connectionName);
            $ran = $repository->getRan();
            $this->assertMigrationNamesFitRepository();
            $this->assertFrameworkMigrationState($connectionName, $ran);
            $schemaAlreadyExists = AzharilaundrySchemaContract::prepareBaseline($connection, $ran);
            if ($schemaAlreadyExists) {
                $this->assertLayananMigrationState($connectionName);
            }

            $migrator = $this->laravel->make('migrator');
            $pdo = $connection->getPdo();
            $migrator->usingConnection($connectionName, function () use ($migrator, $connectionName, $pdo): void {
                $migrator->run($this->migrationPaths(), ['step' => false]);

                if (spl_object_id(DB::connection($connectionName)->getPdo()) !== spl_object_id($pdo)) {
                    throw new RuntimeException('Koneksi database berubah selama migration.');
                }
            });

            AzharilaundrySchemaContract::assertExistingSchema($connection);
            AzharilaundrySchemaContract::assertTokenResetSchema($connection);
            if (! in_array('2026_11_22_000000_adopt_existing_azharilaundry_schema', $repository->getRan(), true)) {
                throw new RuntimeException('Baseline Azharilaundry belum tercatat setelah migrator selesai.');
            }
            AzharilaundrySchemaContract::finishBaseline($connection);
            $this->info('Migration Azharilaundry selesai dan schema terverifikasi.');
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
            && ! str_starts_with(strtolower($identity->database_name), 'azharilaundry_disposable')) {
            throw new RuntimeException('--disposable hanya diizinkan untuk database bernama azharilaundry_disposable*.');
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
            database_path('migrations/azharilaundry/2026_11_22_000001_create_token_reset_kata_sandi_table.php'),
            database_path('migrations/2026_11_23_000001_add_description_and_active_status_to_layanan_table.php'),
            database_path('migrations/2026_11_26_000001_make_transaksi_customer_index_non_unique.php'),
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
