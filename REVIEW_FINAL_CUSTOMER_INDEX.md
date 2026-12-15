# Final Review: Customer Index Migration

Pemeriksaan read-only terhadap implementasi saat ini pada:

- `app/Console/Commands/AzharilaundryMigrate.php`
- `tests/Feature/AzharilaundryCustomerIndexMigrationTest.php`

Tidak ada kode, konfigurasi, database, atau Git index yang diubah dalam pemeriksaan ini. Tidak ada migration yang dijalankan.

## 1. Signature command

Signature lengkap pada `AzharilaundryMigrate.php`:

```php
protected $signature = 'azharilaundry:migrate {--disposable : Require a disposable database name for isolated test runs} {--allow-operational : Explicitly allow the local azharilaundry database for the customer index migration} {--only-token-reset-cleanup : Run only the approved token reset cleanup migration} {--only-customer-index : Run only the approved customer index migration}';
```

## 2. Implementasi lengkap `assertLocalCustomerIndexTarget()`

Implementasi pada `AzharilaundryMigrate.php`:

```php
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
    if (str_starts_with($database, 'azharilaundry_disposable')) {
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
```

## 3. Implementasi lengkap pemeriksaan migration ledger

Berikut keseluruhan `runOnlyCustomerIndexMigration()` dari `AzharilaundryMigrate.php`, termasuk pemeriksaan ledger sebelum dan sesudah migration:

```php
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
```

## 4. Test dan cakupan bukti

### Pemeriksaan host dan port lokal

`setUp()` pada `AzharilaundryCustomerIndexMigrationTest.php` memeriksa database disposable kosong, konfigurasi host loopback, hostname server yang sama dengan hostname mesin lokal, serta port konfigurasi yang sama dengan `@@port`:

```php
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
```

### Opsi target dan kombinasi yang ditolak

Test berikut membuktikan bahwa database disposable tanpa `--disposable` ditolak, dan kombinasi `--disposable` bersama `--allow-operational` pada database disposable juga ditolak:

```php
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
```

### Ledger lama dan satu catatan baru

Test command terbatas berikut memasukkan dua catatan ledger lama, menyimpan snapshot `id`, `migration`, dan `batch`, lalu membandingkan seluruh catatan lama sesudah migration. Test juga memastikan hanya ada satu catatan baru untuk migration indeks, di batch berikutnya:

```php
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
```

**Batas cakupan test:** source guard untuk `azharilaundry` tanpa `--allow-operational` ada di `assertLocalCustomerIndexTarget()`, tetapi tidak ditemukan test yang menjalankan kondisi tersebut terhadap database operasional. Test opsi di atas hanya memverifikasi target disposable. Tidak ada koneksi atau command migration terhadap database operasional yang dilakukan dalam review ini.

## 5. Command yang akan digunakan

Untuk database disposable yang telah diverifikasi:

```powershell
php artisan azharilaundry:migrate --only-customer-index --disposable
```

Untuk database operasional lokal `azharilaundry`, hanya setelah persetujuan eksplisit:

```powershell
php artisan azharilaundry:migrate --only-customer-index --allow-operational
```

Jangan menyertakan password pada command. Identitas host, port, dan database tetap harus cocok dengan koneksi lokal yang diverifikasi.

## 6. Jalur migration normal

`runNormalMigrations()` tidak berubah dalam perubahan yang ditinjau. Pada `handle()`, jalur normal tetap dipilih apabila kedua opsi migration khusus tidak diberikan:

```php
if ($onlyTokenResetCleanup) {
    $this->runOnlyTokenResetCleanup($connection, $connectionName);
} elseif ($onlyCustomerIndex) {
    $this->runOnlyCustomerIndexMigration($connection, $connectionName);
} else {
    $this->runNormalMigrations($connection, $connectionName);
}
```

`--allow-operational` juga ditolak bila tidak digunakan bersama `--only-customer-index`.

## 7. Status migration operasional

Migration indeks pelanggan pada database operasional **belum dijalankan**. Pemeriksaan ini hanya membaca kode dan test; tidak ada migration atau perubahan database yang dilakukan.
