<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AzharilaundryLayananMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') !== '1') {
            $this->markTestSkipped('Set AZHARILAUNDRY_MYSQL_DISPOSABLE=1 to run disposable MySQL migration tests.');
        }

        config(['database.default' => 'mysql']);
        DB::purge('mysql');

        if (! str_starts_with(strtolower((string) DB::connection('mysql')->getDatabaseName()), 'azharilaundry_disposable')) {
            throw new RuntimeException('MySQL migration tests require an azharilaundry_disposable* database.');
        }

        Schema::connection('mysql')->dropIfExists('layanan');
    }

    protected function tearDown(): void
    {
        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') === '1'
            && str_starts_with(strtolower((string) config('database.connections.mysql.database')), 'azharilaundry_disposable')) {
            Schema::connection('mysql')->dropIfExists('layanan');
        }

        parent::tearDown();
    }

    public function test_both_columns_are_added_when_neither_exists(): void
    {
        $this->createBaseTable();

        $this->runMigration();

        $columns = $this->serviceColumns();
        $this->assertSame('text', strtolower($columns['deskripsi_layanan']->COLUMN_TYPE));
        $this->assertSame('YES', $columns['deskripsi_layanan']->IS_NULLABLE);
        $this->assertSame('tinyint(1)', strtolower($columns['status_layanan_aktif']->COLUMN_TYPE));
        $this->assertSame('NO', $columns['status_layanan_aktif']->IS_NULLABLE);
        $this->assertSame('1', (string) $columns['status_layanan_aktif']->COLUMN_DEFAULT);
    }

    public function test_correct_existing_columns_are_left_unchanged(): void
    {
        $this->createBaseTable();
        Schema::connection('mysql')->table('layanan', function (Blueprint $table): void {
            $table->text('deskripsi_layanan')->nullable();
            $table->boolean('status_layanan_aktif')->default(true);
        });
        $before = $this->serviceColumns();

        $this->runMigration();

        $this->assertEquals($before, $this->serviceColumns());
    }

    public function test_partial_column_state_is_rejected_without_adding_the_missing_column(): void
    {
        $this->createBaseTable();
        Schema::connection('mysql')->table('layanan', function (Blueprint $table): void {
            $table->text('deskripsi_layanan')->nullable();
        });

        try {
            $this->runMigration();
            $this->fail('Migration seharusnya menolak kolom layanan yang hanya sebagian tersedia.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('harus tersedia bersama-sama', $exception->getMessage());
        }

        $columns = $this->serviceColumns();
        $this->assertArrayHasKey('deskripsi_layanan', $columns);
        $this->assertArrayNotHasKey('status_layanan_aktif', $columns);
    }

    public function test_wrong_status_default_is_rejected_without_ddl(): void
    {
        $this->createBaseTable();
        Schema::connection('mysql')->table('layanan', function (Blueprint $table): void {
            $table->text('deskripsi_layanan')->nullable();
            $table->boolean('status_layanan_aktif')->default(false);
        });
        $before = $this->serviceColumns();

        try {
            $this->runMigration();
            $this->fail('Migration seharusnya menolak default status layanan yang berbeda.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('status_layanan_aktif harus TINYINT(1) NOT NULL DEFAULT 1', $exception->getMessage());
        }

        $this->assertEquals($before, $this->serviceColumns());
    }

    public function test_wrong_description_type_is_rejected_without_ddl(): void
    {
        $this->createBaseTable();
        Schema::connection('mysql')->table('layanan', function (Blueprint $table): void {
            $table->string('deskripsi_layanan', 100)->nullable();
            $table->boolean('status_layanan_aktif')->default(true);
        });
        $before = $this->serviceColumns();

        try {
            $this->runMigration();
            $this->fail('Migration seharusnya menolak tipe deskripsi layanan yang berbeda.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('deskripsi_layanan harus TEXT NULL', $exception->getMessage());
        }

        $this->assertEquals($before, $this->serviceColumns());
    }

    private function createBaseTable(): void
    {
        Schema::connection('mysql')->create('layanan', function (Blueprint $table): void {
            $table->unsignedBigInteger('nomor_layanan')->primary();
        });
    }

    private function runMigration(): void
    {
        $migration = require database_path('migrations/2026_11_23_000001_add_description_and_active_status_to_layanan_table.php');
        $migration->up();
    }

    /**
     * @return array<string, object>
     */
    private function serviceColumns(): array
    {
        $rows = DB::connection('mysql')->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN (?, ?)',
            ['layanan', 'deskripsi_layanan', 'status_layanan_aktif'],
        );
        $columns = [];
        foreach ($rows as $row) {
            $columns[$row->COLUMN_NAME] = $row;
        }

        return $columns;
    }
}
