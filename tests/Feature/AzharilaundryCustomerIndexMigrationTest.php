<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AzharilaundryCustomerIndexMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') !== '1') {
            $this->markTestSkipped('Set AZHARILAUNDRY_MYSQL_DISPOSABLE=1 to run disposable MySQL migration tests.');
        }

        config(['database.default' => 'mysql']);
        DB::purge('mysql');

        $database = DB::connection('mysql')->getDatabaseName();
        if (! str_starts_with(strtolower($database), 'azharilaundry_disposable')) {
            throw new RuntimeException('MySQL migration tests require an azharilaundry_disposable* database.');
        }
    }

    protected function tearDown(): void
    {
        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') === '1'
            && str_starts_with(strtolower((string) config('database.connections.mysql.database')), 'azharilaundry_disposable')) {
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

        $this->jalankanMigration();

        $indexes = $this->indexes();
        $this->assertArrayHasKey('ix_transaksi_nomor_pelanggan', $indexes);
        $this->assertSame(1, $indexes['ix_transaksi_nomor_pelanggan']['non_unique']);
        $this->assertArrayNotHasKey('uq_transaksi_pelanggan', $indexes);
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
