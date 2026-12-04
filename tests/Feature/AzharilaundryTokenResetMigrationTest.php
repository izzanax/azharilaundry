<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AzharilaundryTokenResetMigrationTest extends TestCase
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

        Schema::connection('mysql')->dropIfExists('token_reset_kata_sandi');
    }

    protected function tearDown(): void
    {
        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') === '1'
            && str_starts_with(strtolower((string) config('database.connections.mysql.database')), 'azharilaundry_disposable')) {
            Schema::connection('mysql')->dropIfExists('token_reset_kata_sandi');
        }

        parent::tearDown();
    }

    public function test_fresh_token_reset_table_has_the_dump_collation_and_engine(): void
    {
        $migration = require database_path('migrations/azharilaundry/2026_11_22_000001_create_token_reset_kata_sandi_table.php');
        $migration->up();

        $table = DB::connection('mysql')->selectOne(
            'SELECT ENGINE, TABLE_COLLATION
             FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['token_reset_kata_sandi'],
        );
        $columns = DB::connection('mysql')->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, COLLATION_NAME
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
             ORDER BY ORDINAL_POSITION',
            ['token_reset_kata_sandi'],
        );

        $this->assertSame('InnoDB', $table->ENGINE);
        $this->assertSame('utf8mb4_unicode_ci', $table->TABLE_COLLATION);
        $this->assertSame(
            [
                ['email', 'varchar(100)', 'utf8mb4_unicode_ci'],
                ['token', 'varchar(100)', 'utf8mb4_unicode_ci'],
                ['created_at', 'timestamp', null],
            ],
            array_map(
                static fn (object $column): array => [
                    $column->COLUMN_NAME,
                    strtolower($column->COLUMN_TYPE),
                    $column->COLLATION_NAME,
                ],
                $columns,
            ),
        );
    }
}
