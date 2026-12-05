<?php

namespace Tests\Feature;

use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AzharilaundryCustomerIndexMigrationTest extends TestCase
{
    private bool $testDatabaseInitialized = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') !== '1') {
            $this->markTestSkipped('Set AZHARILAUNDRY_MYSQL_DISPOSABLE=1 to run disposable MySQL migration tests.');
        }

        config(['database.default' => 'mysql']);
        DB::purge('mysql');

        $connection = DB::connection('mysql');
        $database = $connection->getDatabaseName();
        if (! str_starts_with(strtolower($database), 'azharilaundry_disposable')) {
            throw new RuntimeException('MySQL migration tests require an azharilaundry_disposable* database.');
        }

        $identity = $connection->selectOne(
            'SELECT DATABASE() AS database_name, @@hostname AS server_host, @@port AS server_port, VERSION() AS server_version'
        );
        $configuredHost = strtolower((string) $connection->getConfig('host'));
        $localHostname = gethostname();
        $configuredPort = (int) $connection->getConfig('port');
        if (! $identity
            || $identity->database_name !== $database
            || ! in_array($configuredHost, ['127.0.0.1', 'localhost', '::1'], true)
            || ! is_string($localHostname)
            || strtolower(rtrim((string) $identity->server_host, '.')) !== strtolower(rtrim($localHostname, '.'))
            || $configuredPort < 1
            || (int) $identity->server_port !== $configuredPort
            || ! preg_match('/^8\./', (string) $identity->server_version)) {
            throw new RuntimeException('Migration tests require a verified local MySQL 8 disposable database with matching host and port.');
        }

        $tables = $connection->select(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?',
            [$database, 'BASE TABLE'],
        );
        if ($tables !== []) {
            throw new RuntimeException('Disposable migration-test database must be empty; no tables were changed.');
        }

        $this->testDatabaseInitialized = true;
    }

    protected function tearDown(): void
    {
        if ($this->testDatabaseInitialized
            && env('AZHARILAUNDRY_MYSQL_DISPOSABLE') === '1'
            && str_starts_with(strtolower((string) config('database.connections.mysql.database')), 'azharilaundry_disposable')) {
            Schema::connection('mysql')->dropIfExists('migrations');
            Schema::connection('mysql')->dropIfExists('transaksi');
            Schema::connection('mysql')->dropIfExists('pelanggan');
            Schema::connection('mysql')->dropIfExists('pelanggan_lain');
        }

        parent::tearDown();
    }

    public function test_unique_saja_dibuatkan_index_biasa_sebelum_unique_dihapus(): void
    {
        $this->buatSchema(true, false);
        DB::connection('mysql')->table('pelanggan')->insert(['nomor_pelanggan' => 101]);
        DB::connection('mysql')->table('transaksi')->insert(['nomor_pelanggan' => 101]);
        $pelangganBefore = DB::connection('mysql')->table('pelanggan')
            ->get()->map(static fn (object $row): array => (array) $row)->all();
        $transaksiBefore = DB::connection('mysql')->table('transaksi')
            ->get()->map(static fn (object $row): array => (array) $row)->all();

        $this->jalankanMigration();

        $indexes = $this->indexes();
        $this->assertArrayHasKey('ix_transaksi_nomor_pelanggan', $indexes);
        $this->assertSame(1, $indexes['ix_transaksi_nomor_pelanggan']['non_unique']);
        $this->assertArrayNotHasKey('uq_transaksi_pelanggan', $indexes);
        $this->assertSame($pelangganBefore, DB::connection('mysql')->table('pelanggan')
            ->get()->map(static fn (object $row): array => (array) $row)->all());
        $this->assertSame($transaksiBefore, DB::connection('mysql')->table('transaksi')
            ->get()->map(static fn (object $row): array => (array) $row)->all());
        $this->assertSame(1, DB::connection('mysql')->table('transaksi')->where('nomor_pelanggan', 101)->count());
        $this->assertForeignKeyTetapRestrict();
    }

    public function test_unique_dihapus_dan_index_biasa_yang_sudah_ada_dipertahankan(): void
    {
        $this->buatSchema(true, true);

        $this->jalankanMigration();

        $indexes = $this->indexes();
        $this->assertArrayNotHasKey('uq_transaksi_pelanggan', $indexes);
        $this->assertArrayHasKey('ix_customer_existing', $indexes);
        $this->assertSame(1, $indexes['ix_customer_existing']['non_unique']);
        $this->assertForeignKeyTetapRestrict();
    }

    public function test_kondisi_akhir_tidak_mengubah_index(): void
    {
        $this->buatSchema(false, true);
        $before = $this->indexes();

        $this->jalankanMigration();

        $this->assertSame($before, $this->indexes());
        $this->assertForeignKeyTetapRestrict();
    }

    public function test_satu_pelanggan_dapat_direferensikan_dua_transaksi_mysql(): void
    {
        $this->buatSchema(true, false);
        DB::connection('mysql')->table('pelanggan')->insert(['nomor_pelanggan' => 101]);

        $this->jalankanMigration();
        DB::connection('mysql')->table('transaksi')->insert([
            ['nomor_pelanggan' => 101],
            ['nomor_pelanggan' => 101],
        ]);

        $this->assertSame(2, DB::connection('mysql')->table('transaksi')->where('nomor_pelanggan', 101)->count());
        $this->assertSame(1, DB::connection('mysql')->table('pelanggan')->count());
        $this->assertForeignKeyTetapRestrict();
    }

    public function test_unique_index_komposit_yang_ambigu_menghentikan_migration_tanpa_ddl(): void
    {
        $this->buatSchema(false, false);
        Schema::connection('mysql')->table('transaksi', function (Blueprint $table): void {
            $table->string('kode_uji', 16);
            $table->unique(['nomor_pelanggan', 'kode_uji'], 'uq_customer_composite');
        });
        $before = $this->indexes();

        try {
            $this->jalankanMigration();
            $this->fail('Migration seharusnya menolak index unique komposit yang ambigu.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('bersifat komposit', $exception->getMessage());
        }

        $this->assertSame($before, $this->indexes());
        $this->assertForeignKeyTetapRestrict();
    }

    public function test_foreign_key_yang_salah_menghentikan_migration_tanpa_mengubah_index(): void
    {
        $this->buatSchema(true, false, false);
        $before = $this->indexes();

        try {
            $this->jalankanMigration();
            $this->fail('Migration seharusnya menolak foreign key yang salah.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Foreign key transaksi.nomor_pelanggan', $exception->getMessage());
        }

        $this->assertSame($before, $this->indexes());
    }

    public function test_command_terbatas_hanya_menjalankan_migration_index_dan_menjaga_data_relasi(): void
    {
        $this->buatSchema(true, false);
        DB::connection('mysql')->table('pelanggan')->insert(['nomor_pelanggan' => 101]);
        DB::connection('mysql')->table('transaksi')->insert(['nomor_pelanggan' => 101]);
        $this->buatMigrationLedger();
        DB::connection('mysql')->table('migrations')->insert([
            ['migration' => '2026_11_22_000000_adopt_existing_azharilaundry_schema', 'batch' => 2],
            ['migration' => '2026_11_23_000001_add_description_and_active_status_to_layanan_table', 'batch' => 3],
        ]);

        $tablesBefore = $this->tableNames();
        $pelangganBefore = DB::connection('mysql')->table('pelanggan')
            ->get()->map(static fn (object $row): array => (array) $row)->all();
        $transaksiBefore = DB::connection('mysql')->table('transaksi')
            ->get()->map(static fn (object $row): array => (array) $row)->all();
        $migrationRowsBefore = $this->migrationRows();
        $foreignKeysBefore = $this->foreignKeys();
        $started = [];
        Event::listen(MigrationStarted::class, function (MigrationStarted $event) use (&$started): void {
            $started[] = [$event->name, $event->method];
        });

        $exitCode = Artisan::call('azharilaundry:migrate', [
            '--disposable' => true,
            '--only-customer-index' => true,
        ]);

        $this->assertSame(0, $exitCode, Artisan::output());
        $this->assertSame(
            [['2026_11_26_000001_make_transaksi_customer_index_non_unique', 'up']],
            $started,
        );
        $this->assertSame($tablesBefore, $this->tableNames());
        $this->assertSame($pelangganBefore, DB::connection('mysql')->table('pelanggan')
            ->get()->map(static fn (object $row): array => (array) $row)->all());
        $this->assertSame($transaksiBefore, DB::connection('mysql')->table('transaksi')
            ->get()->map(static fn (object $row): array => (array) $row)->all());
        $this->assertSame($foreignKeysBefore, $this->foreignKeys());

        $indexes = $this->indexes();
        $this->assertArrayNotHasKey('uq_transaksi_pelanggan', $indexes);
        $this->assertSame(1, $indexes['ix_transaksi_nomor_pelanggan']['non_unique']);
        $this->assertForeignKeyTetapRestrict();

        $migrationRowsAfter = $this->migrationRows();
        $preservedMigrationRows = array_values(array_filter(
            $migrationRowsAfter,
            static fn (array $row): bool => $row[1] !== '2026_11_26_000001_make_transaksi_customer_index_non_unique',
        ));
        $newMigrationRows = array_values(array_filter(
            $migrationRowsAfter,
            static fn (array $row): bool => $row[1] === '2026_11_26_000001_make_transaksi_customer_index_non_unique',
        ));
        $this->assertSame($migrationRowsBefore, $preservedMigrationRows);
        $this->assertCount(1, $newMigrationRows);
        $this->assertSame(4, $newMigrationRows[0][2]);
        $this->assertSame(1, (int) DB::connection('mysql')
            ->selectOne('SELECT IS_FREE_LOCK(?) AS is_free', ['azharilaundry:migrate:v1'])->is_free);
    }

    public function test_opsi_persetujuan_harus_cocok_dengan_target_database(): void
    {
        try {
            Artisan::call('azharilaundry:migrate', [
                '--only-customer-index' => true,
            ]);
            $this->fail('Database disposable seharusnya mensyaratkan opsi --disposable.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Database disposable hanya dapat dipakai bersama opsi --disposable', $exception->getMessage());
        }

        try {
            Artisan::call('azharilaundry:migrate', [
                '--disposable' => true,
                '--allow-operational' => true,
                '--only-customer-index' => true,
            ]);
            $this->fail('Database disposable seharusnya menolak opsi --allow-operational.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('--allow-operational tidak dapat digunakan untuk database disposable', $exception->getMessage());
        }
    }

    public function test_command_tidak_menjalankan_ulang_migration_tercatat_dengan_index_valid(): void
    {
        $this->buatSchema(false, true);
        $this->buatMigrationLedger();
        DB::connection('mysql')->table('migrations')->insert([
            'migration' => '2026_11_26_000001_make_transaksi_customer_index_non_unique',
            'batch' => 1,
        ]);
        $before = $this->indexes();
        $started = [];
        Event::listen(MigrationStarted::class, function (MigrationStarted $event) use (&$started): void {
            $started[] = [$event->name, $event->method];
        });

        $exitCode = Artisan::call('azharilaundry:migrate', [
            '--disposable' => true,
            '--only-customer-index' => true,
        ]);

        $this->assertSame(0, $exitCode, Artisan::output());
        $this->assertSame([], $started);
        $this->assertSame($before, $this->indexes());
        $this->assertCount(1, DB::connection('mysql')->table('migrations')
            ->where('migration', '2026_11_26_000001_make_transaksi_customer_index_non_unique')
            ->get());
    }

    private function buatSchema(bool $unique, bool $normal, bool $foreignKeyCorrect = true): void
    {
        $schema = Schema::connection('mysql');
        $schema->dropIfExists('transaksi');
        $schema->dropIfExists('pelanggan');
        $schema->dropIfExists('pelanggan_lain');

        $schema->create('pelanggan', function (Blueprint $table): void {
            $table->unsignedBigInteger('nomor_pelanggan')->primary();
        });
        $schema->create('pelanggan_lain', function (Blueprint $table): void {
            $table->unsignedBigInteger('nomor_pelanggan')->primary();
        });
        $schema->create('transaksi', function (Blueprint $table) use ($unique, $normal, $foreignKeyCorrect): void {
            $table->bigIncrements('nomor_urutan_transaksi');
            $table->unsignedBigInteger('nomor_pelanggan');

            if ($unique) {
                $table->unique('nomor_pelanggan', 'uq_transaksi_pelanggan');
            }
            if ($normal) {
                $table->index('nomor_pelanggan', 'ix_customer_existing');
            }

            $table->foreign('nomor_pelanggan', 'fk_transaksi_pelanggan')
                ->references('nomor_pelanggan')
                ->on($foreignKeyCorrect ? 'pelanggan' : 'pelanggan_lain')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    private function jalankanMigration(): void
    {
        $migration = require database_path('migrations/2026_11_26_000001_make_transaksi_customer_index_non_unique.php');
        $migration->up();
    }

    private function buatMigrationLedger(): void
    {
        Schema::connection('mysql')->create('migrations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->increments('id');
            $table->string('migration', 100)
                ->charset('utf8mb4')
                ->collation('utf8mb4_unicode_ci');
            $table->integer('batch');
        });
    }

    /**
     * @return list<array{int, string, int}>
     */
    private function migrationRows(): array
    {
        return DB::connection('mysql')->table('migrations')
            ->orderBy('id')
            ->get(['id', 'migration', 'batch'])
            ->map(static fn (object $row): array => [(int) $row->id, $row->migration, (int) $row->batch])
            ->all();
    }

    /**
     * @return list<string>
     */
    private function tableNames(): array
    {
        $rows = DB::connection('mysql')->select(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ? ORDER BY TABLE_NAME',
            ['BASE TABLE'],
        );

        return array_map(static fn (object $row): string => $row->TABLE_NAME, $rows);
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function foreignKeys(): array
    {
        $rows = DB::connection('mysql')->select(
            'SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME,
                    k.REFERENCED_COLUMN_NAME, r.DELETE_RULE, r.UPDATE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
             JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
              AND r.TABLE_NAME = k.TABLE_NAME
              AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION'
        );

        return array_map(static fn (object $row): array => array_values((array) $row), $rows);
    }

    /**
     * @return array<string, array{non_unique: int, columns: list<string>}>
     */
    private function indexes(): array
    {
        $rows = DB::connection('mysql')->select(
            'SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
             ORDER BY INDEX_NAME, SEQ_IN_INDEX',
            ['transaksi'],
        );
        $indexes = [];

        foreach ($rows as $row) {
            $indexes[$row->INDEX_NAME]['non_unique'] = (int) $row->NON_UNIQUE;
            $indexes[$row->INDEX_NAME]['columns'][] = $row->COLUMN_NAME;
        }

        return $indexes;
    }

    private function assertForeignKeyTetapRestrict(): void
    {
        $row = DB::connection('mysql')->selectOne(
            'SELECT kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME,
                    rc.DELETE_RULE, rc.UPDATE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE AS kcu
             INNER JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS AS rc
                 ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
                 AND rc.TABLE_NAME = kcu.TABLE_NAME
                 AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             WHERE kcu.CONSTRAINT_SCHEMA = DATABASE() AND kcu.TABLE_NAME = ?
               AND kcu.COLUMN_NAME = ? AND kcu.REFERENCED_TABLE_NAME IS NOT NULL',
            ['transaksi', 'nomor_pelanggan'],
        );

        $this->assertSame('pelanggan', $row->REFERENCED_TABLE_NAME);
        $this->assertSame('nomor_pelanggan', $row->REFERENCED_COLUMN_NAME);
        $this->assertSame('RESTRICT', $row->DELETE_RULE);
        $this->assertSame('RESTRICT', $row->UPDATE_RULE);
    }
}
