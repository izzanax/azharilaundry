<?php

namespace Tests\Feature;

use App\Console\Commands\AzharilaundryMigrate;
use App\Support\Database\AzharilaundryBaselineSchema;
use App\Support\Database\AzharilaundrySchemaContract;
use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;

class AzharilaundryTokenResetMigrationTest extends TestCase
{
    private bool $testDatabaseInitialized = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') !== '1') {
            $this->markTestSkipped('Set AZHARILAUNDRY_MYSQL_DISPOSABLE=1 to run disposable MySQL migration tests.');
        }

        config([
            'database.default' => 'mysql',
            'session.driver' => 'file',
            'cache.default' => 'file',
            'queue.default' => 'database',
        ]);
        DB::purge('mysql');

        $connection = DB::connection('mysql');
        if (! str_starts_with(strtolower($connection->getDatabaseName()), 'azharilaundry_disposable')) {
            throw new RuntimeException('MySQL migration tests require an azharilaundry_disposable* database.');
        }

        $identity = $connection->selectOne(
            'SELECT DATABASE() AS database_name, VERSION() AS server_version'
        );
        if (! $identity
            || $identity->database_name !== $connection->getDatabaseName()
            || ! preg_match('/^8\./', (string) $identity->server_version)) {
            throw new RuntimeException('Migration tests require a verified MySQL 8 disposable database.');
        }

        $tables = $connection->select(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?',
            [$connection->getDatabaseName(), 'BASE TABLE'],
        );
        if ($tables !== []) {
            throw new RuntimeException('Disposable migration-test database must be empty; no tables were changed.');
        }

        $this->testDatabaseInitialized = true;
    }

    protected function tearDown(): void
    {
        if ($this->testDatabaseInitialized && env('AZHARILAUNDRY_MYSQL_DISPOSABLE') === '1') {
            $connection = DB::connection('mysql');
            if (str_starts_with(strtolower($connection->getDatabaseName()), 'azharilaundry_disposable')) {
                $connection->statement('SET FOREIGN_KEY_CHECKS=0');
                try {
                    foreach ($this->tableNames() as $table) {
                        $connection->getSchemaBuilder()->dropIfExists($table);
                    }
                } finally {
                    $connection->statement('SET FOREIGN_KEY_CHECKS=1');
                }
            }
        }

        parent::tearDown();
    }

    public function test_official_migrator_drops_only_the_legacy_table_and_preserves_history_data_and_schema(): void
    {
        $connection = DB::connection('mysql');
        $this->createBaselineSchema($connection);
        $this->createFrameworkAndLegacyTables();
        $this->seedProtectedRows();
        $this->createMigrationLedger();

        $this->assertHistoricalCreatorIsExcludedFromOfficialAllowlist();

        $tablesBefore = $this->tableNames();
        $rowCountsBefore = $this->domainRowCounts();
        $foreignKeysBefore = $this->foreignKeyCount();
        $historicalMigration = $connection->table('migrations')
            ->where('migration', '2026_11_22_000001_create_token_reset_kata_sandi_table')
            ->value('migration');

        $exitCode = Artisan::call('azharilaundry:migrate', ['--disposable' => true]);
        $this->assertSame(0, $exitCode, Artisan::output());

        $this->assertFalse(Schema::connection('mysql')->hasTable('token_reset_kata_sandi'));
        $this->assertSame(
            array_values(array_diff($tablesBefore, ['token_reset_kata_sandi'])),
            $this->tableNames(),
        );
        $this->assertSame($rowCountsBefore, $this->domainRowCounts());
        $this->assertSame($foreignKeysBefore, $this->foreignKeyCount());
        $this->assertSame(
            $historicalMigration,
            $connection->table('migrations')
                ->where('migration', '2026_11_22_000001_create_token_reset_kata_sandi_table')
                ->value('migration'),
        );
        $this->assertDatabaseHas('migrations', [
            'migration' => '2026_12_05_000001_drop_token_reset_kata_sandi_table',
        ], 'mysql');

        AzharilaundrySchemaContract::assertExistingSchema($connection);
        $this->get('/ready')->assertOk()->assertExactJson(['status' => 'ready']);

        $this->runCleanupMigrationDirectly();
        $this->assertFalse(Schema::connection('mysql')->hasTable('token_reset_kata_sandi'));
        $this->assertSame($rowCountsBefore, $this->domainRowCounts());
        $this->assertDatabaseCount('bantuan_penggantian_kata_sandi_kasir', 1, 'mysql');
    }

    public function test_normal_migration_rejects_token_data_without_any_database_changes(): void
    {
        $connection = DB::connection('mysql');
        $this->createBaselineSchema($connection);
        $this->createFrameworkAndLegacyTables();
        $this->seedProtectedRows();
        $this->createMigrationLedger();
        $connection->table('token_reset_kata_sandi')->insert([
            'email' => 'synthetic@example.test',
            'token' => 'synthetic-token',
            'created_at' => now(),
        ]);
        $before = $this->databaseState();

        $exception = null;
        try {
            Artisan::call('azharilaundry:migrate', ['--disposable' => true]);
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertStringContainsString('berisi 1 record', $exception->getMessage());
        $this->assertSame($before, $this->databaseState());
        $this->assertDatabaseCount('token_reset_kata_sandi', 1, 'mysql');
        $this->assertDatabaseCount('bantuan_penggantian_kata_sandi_kasir', 1, 'mysql');
        $this->assertDatabaseMissing('migrations', [
            'migration' => '2026_12_05_000001_drop_token_reset_kata_sandi_table',
        ], 'mysql');
    }

    public function test_cleanup_migration_rejects_token_data_without_changing_it(): void
    {
        $this->prepareSpecialCleanupFixture(tokenHasData: true);
        $before = $this->databaseState();

        $exception = null;
        try {
            $this->runCleanupMigrationDirectly();
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertStringContainsString('berisi 1 record', $exception->getMessage());
        $this->assertSame($before, $this->databaseState());
        $this->assertDatabaseCount('token_reset_kata_sandi', 1, 'mysql');
        $this->assertDatabaseCount('bantuan_penggantian_kata_sandi_kasir', 1, 'mysql');
    }

    public function test_cleanup_migration_rejects_foreign_keys_involving_token_table_without_changes(): void
    {
        $this->prepareSpecialCleanupFixture();
        Schema::connection('mysql')->create('token_reset_dependents', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->string('email', 100);
            $table->foreign('email', 'fk_token_reset_dependents')
                ->references('email')
                ->on('token_reset_kata_sandi');
        });
        $before = $this->databaseState();

        $exception = null;
        try {
            $this->runCleanupMigrationDirectly();
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertStringContainsString('foreign key terkait', strtolower($exception->getMessage()));
        $this->assertSame($before, $this->databaseState());
    }

    public function test_cleanup_migration_safely_handles_a_missing_target(): void
    {
        $this->prepareSpecialCleanupFixture(withTokenTable: false);
        $before = $this->databaseState();

        $this->runCleanupMigrationDirectly();

        $this->assertSame($before, $this->databaseState());
        $this->assertFalse(Schema::connection('mysql')->hasTable('token_reset_kata_sandi'));
    }

    public function test_special_cleanup_runs_only_the_target_migration_and_preserves_other_database_state(): void
    {
        $this->prepareSpecialCleanupFixture();
        $before = $this->databaseState();
        $started = [];
        Event::listen(MigrationStarted::class, function (MigrationStarted $event) use (&$started): void {
            $started[] = [$event->name, $event->method];
        });

        $exitCode = $this->runSpecialCleanup();

        $this->assertSame(0, $exitCode, Artisan::output());
        $after = $this->databaseState();
        $this->assertOnlyCleanupMigrationWasAdded($before, $after);
        $this->assertCleanupIntegrity($before, $after, true);
        $this->assertSame([['2026_12_05_000001_drop_token_reset_kata_sandi_table', 'up']], $started);
        $this->assertFalse(Schema::connection('mysql')->hasTable('token_reset_kata_sandi'));
        $this->assertDatabaseCount('bantuan_penggantian_kata_sandi_kasir', 1, 'mysql');
        $this->assertFalse(Schema::connection('mysql')->hasTable('azharilaundry_baseline_pending'));
        $this->assertDatabaseMissing('migrations', [
            'migration' => '2026_11_22_000000_adopt_existing_azharilaundry_schema',
        ], 'mysql');
        $this->assertDatabaseMissing('migrations', [
            'migration' => '2026_11_26_000001_make_transaksi_customer_index_non_unique',
        ], 'mysql');
        $this->assertDatabaseMissing('migrations', [
            'migration' => '0001_01_01_000002_create_jobs_table',
        ], 'mysql');
        $this->assertFalse(Schema::connection('mysql')->hasTable('cache'));
        $this->assertFalse(Schema::connection('mysql')->hasTable('cache_locks'));
    }

    public function test_special_cleanup_handles_a_missing_target_without_dropping_other_objects(): void
    {
        $this->prepareSpecialCleanupFixture(withTokenTable: false);
        $before = $this->databaseState();
        $started = [];
        Event::listen(MigrationStarted::class, function (MigrationStarted $event) use (&$started): void {
            $started[] = [$event->name, $event->method];
        });

        $exitCode = $this->runSpecialCleanup();

        $this->assertSame(0, $exitCode, Artisan::output());
        $after = $this->databaseState();
        $this->assertOnlyCleanupMigrationWasAdded($before, $after);
        $this->assertCleanupIntegrity($before, $after, false);
        $this->assertSame([['2026_12_05_000001_drop_token_reset_kata_sandi_table', 'up']], $started);
    }

    public function test_special_cleanup_rejects_token_data_without_any_database_changes(): void
    {
        $this->prepareSpecialCleanupFixture(tokenHasData: true);
        $before = $this->databaseState();

        $exception = null;
        try {
            $this->runSpecialCleanup();
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertStringContainsString('berisi data', $exception->getMessage());
        $this->assertSame($before, $this->databaseState());
        $this->assertSame(1, (int) DB::connection('mysql')
            ->selectOne('SELECT IS_FREE_LOCK(?) AS is_free', ['azharilaundry:migrate:v1'])->is_free);
    }

    public function test_special_cleanup_does_not_run_again_when_its_migration_is_already_recorded(): void
    {
        $this->prepareSpecialCleanupFixture(withTokenTable: false, recordCleanup: true);
        $before = $this->databaseState();
        $started = [];
        Event::listen(MigrationStarted::class, function (MigrationStarted $event) use (&$started): void {
            $started[] = [$event->name, $event->method];
        });

        $exitCode = $this->runSpecialCleanup();

        $this->assertSame(0, $exitCode, Artisan::output());
        $this->assertSame($before, $this->databaseState());
        $this->assertSame([], $started);
    }

    public function test_special_cleanup_rejects_foreign_keys_involving_the_target_without_changes(): void
    {
        $this->prepareSpecialCleanupFixture();
        Schema::connection('mysql')->create('token_reset_dependents', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->string('email', 100);
            $table->foreign('email', 'fk_token_reset_dependents')
                ->references('email')
                ->on('token_reset_kata_sandi');
        });
        $before = $this->databaseState();

        $exception = null;
        try {
            $this->runSpecialCleanup();
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertStringContainsString('Foreign key', $exception->getMessage());
        $this->assertSame($before, $this->databaseState());
    }

    public function test_special_cleanup_refuses_an_existing_baseline_marker_without_changes(): void
    {
        $this->prepareSpecialCleanupFixture();
        Schema::connection('mysql')->create('azharilaundry_baseline_pending', function (Blueprint $table): void {
            $table->id();
        });
        $before = $this->databaseState();

        $exception = null;
        try {
            $this->runSpecialCleanup();
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertStringContainsString('Penanda baseline', $exception->getMessage());
        $this->assertSame($before, $this->databaseState());
    }

    public function test_cleanup_migration_explicitly_refuses_rollback_and_keeps_ledger_entry(): void
    {
        $this->prepareSpecialCleanupFixture();
        $this->assertSame(0, $this->runSpecialCleanup(), Artisan::output());
        $rowsBeforeRollback = $this->migrationRows();
        $migrationPath = database_path('migrations/azharilaundry/2026_12_05_000001_drop_token_reset_kata_sandi_table.php');
        $repository = app('migration.repository');
        $repository->setSource('mysql');
        $migrator = app('migrator');

        $exception = null;
        try {
            $migrator->usingConnection('mysql', function () use ($migrator, $migrationPath): void {
                $migrator->rollback([$migrationPath], ['step' => 1]);
            });
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertStringContainsString('irreversible', strtolower($exception->getMessage()));
        $this->assertSame($rowsBeforeRollback, $this->migrationRows());
        $this->assertFalse(Schema::connection('mysql')->hasTable('token_reset_kata_sandi'));
    }

    private function prepareSpecialCleanupFixture(
        bool $withTokenTable = true,
        bool $recordCleanup = false,
        bool $tokenHasData = false,
    ): void {
        $connection = DB::connection('mysql');
        $this->createBaselineSchema($connection);
        $this->createFrameworkAndLegacyTables($withTokenTable);
        $this->seedProtectedRows();
        $this->createMigrationLedger([
            ['migration' => '2026_11_22_000001_create_token_reset_kata_sandi_table', 'batch' => 1],
            ['migration' => '2026_11_23_000001_add_description_and_active_status_to_layanan_table', 'batch' => 2],
            ...($recordCleanup
                ? [['migration' => '2026_12_05_000001_drop_token_reset_kata_sandi_table', 'batch' => 3]]
                : []),
        ]);

        if ($tokenHasData) {
            $connection->table('token_reset_kata_sandi')->insert([
                'email' => 'synthetic@example.test',
                'token' => 'synthetic-token',
                'created_at' => now(),
            ]);
        }
    }

    private function runSpecialCleanup(): int
    {
        return Artisan::call('azharilaundry:migrate', [
            '--disposable' => true,
            '--only-token-reset-cleanup' => true,
        ]);
    }

    private function runCleanupMigrationDirectly(): void
    {
        $migration = require database_path('migrations/azharilaundry/2026_12_05_000001_drop_token_reset_kata_sandi_table.php');
        $migration->up();
    }

    private function assertCleanupIntegrity(array $before, array $after, bool $targetExisted): void
    {
        $expectedTables = $targetExisted
            ? array_values(array_diff($before['tables'], ['token_reset_kata_sandi']))
            : $before['tables'];

        $this->assertSame($expectedTables, $after['tables']);
        $this->assertSame($before['row_counts'], $after['row_counts']);
        $this->assertSame($before['indexes'], $after['indexes']);
        $this->assertSame($before['foreign_keys'], $after['foreign_keys']);
        $this->assertSame($before['migration_table'], $after['migration_table']);
        $this->assertNull($after['token_row_count']);
    }

    private function assertOnlyCleanupMigrationWasAdded(array $before, array $after): void
    {
        $this->assertCount(count($before['migration_rows']) + 1, $after['migration_rows']);
        $beforeIds = array_column($before['migration_rows'], 0);
        $added = array_values(array_filter(
            $after['migration_rows'],
            static fn (array $row): bool => ! in_array($row[0], $beforeIds, true),
        ));
        $this->assertCount(1, $added);
        $this->assertSame('2026_12_05_000001_drop_token_reset_kata_sandi_table', $added[0][1]);
    }

    private function databaseState(): array
    {
        $connection = DB::connection('mysql');
        $tables = $this->tableNames();
        $rowCounts = [];
        foreach (array_diff($tables, ['migrations', 'token_reset_kata_sandi']) as $table) {
            $rowCounts[$table] = (int) $connection->table($table)->count();
        }
        ksort($rowCounts);

        return [
            'tables' => $tables,
            'row_counts' => $rowCounts,
            'token_row_count' => in_array('token_reset_kata_sandi', $tables, true)
                ? (int) $connection->table('token_reset_kata_sandi')->count()
                : null,
            'indexes' => $this->metadataRows($connection->select(
                'SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, COLLATION, SUB_PART, NULLABLE, INDEX_TYPE, EXPRESSION
                 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME <> ?
                 ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX',
                ['token_reset_kata_sandi'],
            )),
            'foreign_keys' => $this->metadataRows($connection->select(
                'SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.ORDINAL_POSITION,
                        k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.UPDATE_RULE, r.DELETE_RULE
                 FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
                 JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r
                   ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
                  AND r.TABLE_NAME = k.TABLE_NAME
                  AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
                 WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL
                 ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION'
            )),
            'migration_table' => [
                'table' => (array) $connection->selectOne(
                    'SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                    ['migrations'],
                ),
                'columns' => $this->metadataRows($connection->select(
                    'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA,
                            CHARACTER_SET_NAME, COLLATION_NAME, GENERATION_EXPRESSION
                     FROM INFORMATION_SCHEMA.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
                    ['migrations'],
                )),
                'indexes' => $this->metadataRows($connection->select(
                    'SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, COLLATION, SUB_PART, INDEX_TYPE, EXPRESSION
                     FROM INFORMATION_SCHEMA.STATISTICS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX',
                    ['migrations'],
                )),
            ],
            'migration_rows' => $this->migrationRows(),
        ];
    }

    private function metadataRows(array $rows): array
    {
        return array_map(static fn (object $row): array => array_values((array) $row), $rows);
    }

    private function migrationRows(): array
    {
        return $this->metadataRows(DB::connection('mysql')->table('migrations')
            ->orderBy('id')
            ->get(['id', 'migration', 'batch'])
            ->all());
    }

    private function createBaselineSchema(object $connection): void
    {
        Schema::connection('mysql')->create('azharilaundry_baseline_pending', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->unsignedTinyInteger('id')->primary();
            $table->string('state', 30);
            $table->dateTime('created_at');
        });
        $connection->table('azharilaundry_baseline_pending')->insert([
            'id' => 1,
            'state' => 'baseline_pending',
            'created_at' => now('UTC')->format('Y-m-d H:i:s'),
        ]);

        AzharilaundryBaselineSchema::createMissingTables($connection);
        AzharilaundrySchemaContract::finishBaseline($connection);
    }

    private function createFrameworkAndLegacyTables(bool $createTokenTable = true): void
    {
        $jobsMigration = require database_path('migrations/0001_01_01_000002_create_jobs_table.php');
        $jobsMigration->up();

        if (! $createTokenTable) {
            return;
        }

        Schema::connection('mysql')->create('token_reset_kata_sandi', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->string('email', 100)->primary();
            $table->string('token', 100);
            $table->timestamp('created_at')->nullable();
        });
    }

    private function seedProtectedRows(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $connection = DB::connection('mysql');

        $connection->table('pengguna')->insert([
            'nomor_pengguna' => 1,
            'nama_lengkap' => 'Disposable Operator',
            'nama_pengguna' => 'disposable-operator',
            'alamat_surel' => null,
            'nilai_hash_kata_sandi' => 'synthetic-hash',
            'peran_pengguna' => 'kasir',
            'status_akun_aktif' => true,
            'alamat_surel_terverifikasi_pada' => null,
            'token_pengingat_sesi' => null,
            'dibuat_pada' => $now,
            'diperbarui_pada' => $now,
        ]);
        $connection->table('layanan')->insert([
            'nomor_layanan' => 1,
            'nama_layanan' => 'Disposable Service',
            'satuan_perhitungan' => 'kg',
            'tarif_per_satuan_rupiah' => 100,
            'lama_pengerjaan_hari' => 1,
            'dibuat_pada' => $now,
            'diperbarui_pada' => $now,
            'deskripsi_layanan' => null,
            'status_layanan_aktif' => true,
        ]);
        $connection->table('penghitung_nomor_transaksi')->insert([
            'tanggal_operasional' => '2026-12-05',
            'nomor_terakhir_digunakan' => 1,
            'diperbarui_pada' => $now,
        ]);
        $connection->table('pelanggan')->insert([
            'nomor_pelanggan' => 1,
            'kode_pelanggan' => 'QA-DISPOSABLE',
            'nama_pelanggan' => 'Synthetic Customer',
            'nomor_telepon' => '0000000000',
            'alamat_lengkap' => 'Synthetic address',
            'nomor_pengguna_pembuat' => 1,
            'dibuat_pada' => $now,
            'diperbarui_pada' => $now,
        ]);
        $connection->table('transaksi')->insert([
            'nomor_urutan_transaksi' => 1,
            'kode_transaksi' => 'QA-DISPOSABLE-1',
            'nomor_pelanggan' => 1,
            'nomor_pengguna_pembuat' => 1,
            'nomor_pengguna_kasir_penanggung_jawab' => 1,
            'nomor_pengguna_pencatat' => 1,
            'waktu_transaksi' => $now,
            'tanggal_estimasi_selesai' => '2026-12-06',
            'estimasi_dikunci_pada' => null,
            'status_laundry' => 'diproses',
            'status_pembayaran' => 'belum_dibayar',
            'total_tagihan_rupiah' => 100,
            'kunci_pencegah_pengiriman_transaksi_ganda' => 'qa-disposable-transaction',
            'waktu_pengambilan' => null,
            'nama_pelanggan_saat_transaksi' => 'Synthetic Customer',
            'nomor_telepon_pelanggan_saat_transaksi' => '0000000000',
            'alamat_pelanggan_saat_transaksi' => 'Synthetic address',
            'dibuat_pada' => $now,
            'diperbarui_pada' => $now,
        ]);
        $connection->table('rincian_transaksi')->insert([
            'nomor_rincian_transaksi' => 1,
            'nomor_urutan_transaksi' => 1,
            'nomor_layanan' => 1,
            'nama_layanan_saat_transaksi' => 'Disposable Service',
            'satuan_saat_transaksi' => 'kg',
            'jumlah_layanan' => 1,
            'tarif_satuan_saat_transaksi_rupiah' => 100,
            'lama_pengerjaan_saat_transaksi_hari' => 1,
            'subtotal_rupiah' => 100,
            'dibuat_pada' => $now,
        ]);
        $connection->table('pembayaran')->insert([
            'nomor_pembayaran' => 1,
            'nomor_urutan_transaksi' => 1,
            'jumlah_tagihan_dibayar_rupiah' => 100,
            'uang_diterima_rupiah' => 100,
            'uang_kembalian_rupiah' => 0,
            'metode_pembayaran' => 'tunai',
            'nomor_pengguna_penerima_uang' => 1,
            'nomor_pengguna_pencatat_pembayaran' => 1,
            'waktu_penerimaan_uang' => $now,
            'status_catatan_pembayaran' => 'sah',
            'kunci_pencegah_pencatatan_pembayaran_ganda' => 'qa-disposable-payment',
            'dibuat_pada' => $now,
            'diperbarui_pada' => $now,
        ]);
        $connection->table('penerbitan_nota')->insert([
            'nomor_penerbitan_nota' => 1,
            'nomor_urutan_transaksi' => 1,
            'jenis_nota' => 'pembayaran',
            'nomor_terbitan' => 1,
            'penanda_nota_salinan' => false,
            'nomor_pengguna_peminta' => 1,
            'waktu_permintaan_cetak' => $now,
            'ukuran_kertas' => '80mm',
            'data_nota_pada_saat_penerbitan' => json_encode(['fixture' => true], JSON_THROW_ON_ERROR),
        ]);
        $connection->table('riwayat_penugasan_transaksi')->insert([
            'nomor_riwayat_penugasan' => 1,
            'nomor_urutan_transaksi' => 1,
            'nomor_pengguna_kasir_yang_ditugaskan' => 1,
            'sumber_penugasan' => 'qa',
            'nomor_pengguna_admin_pemberi_penugasan' => null,
            'waktu_penugasan' => $now,
            'nomor_pengguna_admin_pencabut_penugasan' => null,
            'waktu_pencabutan_penugasan' => null,
            'alasan_perubahan_penugasan' => null,
            'status_penugasan' => 'dicabut',
            'dibuat_pada' => $now,
            'diperbarui_pada' => $now,
        ]);
        $connection->table('riwayat_perubahan_status_laundry')->insert([
            'nomor_riwayat_status_laundry' => 1,
            'nomor_urutan_transaksi' => 1,
            'status_sebelumnya' => null,
            'status_sesudahnya' => 'diproses',
            'nomor_pengguna_pengubah' => 1,
            'alasan_perubahan' => null,
            'waktu_perubahan' => $now,
        ]);
        $connection->table('riwayat_perubahan_estimasi')->insert([
            'nomor_riwayat_estimasi' => 1,
            'nomor_urutan_transaksi' => 1,
            'tanggal_estimasi_sebelumnya' => null,
            'tanggal_estimasi_baru' => '2026-12-06',
            'alasan_perubahan' => null,
            'nomor_pengguna_pengubah' => 1,
            'waktu_perubahan' => $now,
        ]);
        $connection->table('riwayat_koreksi_pembayaran')->insert([
            'nomor_riwayat_koreksi_pembayaran' => 1,
            'nomor_pembayaran' => 1,
            'status_pembayaran_sebelumnya' => null,
            'status_pembayaran_sesudahnya' => null,
            'jumlah_rupiah_sebelumnya' => null,
            'jumlah_rupiah_sesudahnya' => null,
            'alasan_koreksi' => 'Synthetic QA record',
            'kode_pengecualian_koreksi' => null,
            'nomor_pengguna_pengoreksi' => 1,
            'waktu_koreksi' => $now,
        ]);
        $connection->table('catatan_rekonsiliasi_pembayaran')->insert([
            'nomor_catatan_rekonsiliasi' => 1,
            'nomor_urutan_transaksi' => 1,
            'nomor_pembayaran' => 1,
            'nomor_pengguna_kasir_penerima_uang' => 1,
            'nomor_pengguna_admin_pemeriksa' => 1,
            'jumlah_uang_diterima_rupiah' => 100,
            'waktu_penerimaan_sebenarnya' => $now,
            'referensi_catatan_insiden' => null,
            'alasan_pemeriksaan' => 'Synthetic QA record',
            'hasil_pemeriksaan' => 'Synthetic QA record',
            'dicatat_pada' => $now,
        ]);
        $connection->table('bantuan_penggantian_kata_sandi_kasir')->insert([
            'nomor_bantuan_penggantian_kata_sandi' => 1,
            'nomor_pengguna_kasir' => 1,
            'nomor_pengguna_admin_penerbit' => 1,
            'nilai_hash_kode_penggantian' => 'synthetic-hash',
            'berlaku_sampai' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
            'digunakan_pada' => null,
            'dibatalkan_pada' => null,
            'jumlah_percobaan_gagal' => 0,
            'dibuat_pada' => $now,
            'diperbarui_pada' => $now,
        ]);
        $connection->table('catatan_aktivitas_pengguna')->insert([
            'nomor_catatan_aktivitas' => 1,
            'nomor_pengguna_pelaku' => 1,
            'nama_tindakan' => 'qa_fixture',
            'jenis_data_sasaran' => 'pengguna',
            'nomor_data_sasaran' => 1,
            'data_sebelumnya' => null,
            'data_sesudahnya' => null,
            'alasan_tindakan' => null,
            'nomor_permintaan' => 'qa-fixture',
            'waktu_aktivitas' => $now,
        ]);
        $connection->table('catatan_operasional')->insert([
            'nomor_catatan_operasional' => 1,
            'nomor_urutan_transaksi' => 1,
            'nomor_pengguna_pencatat' => 1,
            'jenis_catatan' => 'qa',
            'isi_catatan' => 'Synthetic QA record',
            'waktu_pencatatan' => $now,
        ]);
        $connection->table('riwayat_perubahan_data_pelanggan')->insert([
            'nomor_riwayat_perubahan_pelanggan' => 1,
            'nomor_pelanggan' => 1,
            'nama_data_yang_diubah' => 'nama_pelanggan',
            'nilai_sebelumnya' => null,
            'nilai_sesudahnya' => 'Synthetic Customer',
            'alasan_perubahan' => 'Synthetic QA record',
            'nomor_pengguna_pengubah' => 1,
            'waktu_perubahan' => $now,
        ]);
    }

    private function createMigrationLedger(?array $rows = null): void
    {
        Schema::connection('mysql')->create('migrations', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('migration', 100);
            $table->integer('batch');
        });

        $rows ??= [
            ['migration' => '2026_11_22_000000_adopt_existing_azharilaundry_schema', 'batch' => 1],
            ['migration' => '2026_11_22_000001_create_token_reset_kata_sandi_table', 'batch' => 1],
            ['migration' => '2026_11_23_000001_add_description_and_active_status_to_layanan_table', 'batch' => 2],
            ['migration' => '2026_11_26_000001_make_transaksi_customer_index_non_unique', 'batch' => 3],
            ['migration' => '0001_01_01_000002_create_jobs_table', 'batch' => 4],
        ];
        DB::connection('mysql')->table('migrations')->insert($rows);
    }

    private function assertHistoricalCreatorIsExcludedFromOfficialAllowlist(): void
    {
        $command = app(AzharilaundryMigrate::class);
        $migrationPaths = (new ReflectionMethod($command, 'migrationPaths'))->invoke($command);

        $this->assertNotContains(
            database_path('migrations/azharilaundry/2026_11_22_000001_create_token_reset_kata_sandi_table.php'),
            $migrationPaths,
        );
        $this->assertContains(
            database_path('migrations/azharilaundry/2026_12_05_000001_drop_token_reset_kata_sandi_table.php'),
            $migrationPaths,
        );
    }

    /**
     * @return array<string, int>
     */
    private function domainRowCounts(): array
    {
        $counts = [];
        foreach (AzharilaundrySchemaContract::tableNames() as $table) {
            $counts[$table] = DB::connection('mysql')->table($table)->count();
        }

        ksort($counts);

        return $counts;
    }

    /**
     * @return list<string>
     */
    private function tableNames(): array
    {
        $tables = DB::connection('mysql')->select(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ? ORDER BY TABLE_NAME',
            ['BASE TABLE'],
        );

        return array_map(static fn (object $table): string => $table->TABLE_NAME, $tables);
    }

    private function foreignKeyCount(): int
    {
        return (int) DB::connection('mysql')->table('INFORMATION_SCHEMA.KEY_COLUMN_USAGE')
            ->where('CONSTRAINT_SCHEMA', DB::connection('mysql')->getDatabaseName())
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->count();
    }
}
