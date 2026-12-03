<?php

namespace Tests\Feature;

use App\Support\Database\AzharilaundrySchemaContract;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AzharilaundryBaselineRecoveryTest extends TestCase
{
    private const MARKER_TABLE = 'azharilaundry_baseline_pending';

    protected function setUp(): void
    {
        parent::setUp();

        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') !== '1') {
            $this->markTestSkipped('Set AZHARILAUNDRY_MYSQL_DISPOSABLE=1 to run disposable MySQL baseline tests.');
        }

        config(['database.default' => 'mysql']);
        DB::purge('mysql');

        $connection = DB::connection('mysql');
        if (! str_starts_with(strtolower((string) $connection->getDatabaseName()), 'azharilaundry_disposable')) {
            throw new RuntimeException('MySQL baseline tests require an azharilaundry_disposable* database.');
        }

        $schema = Schema::connection('mysql');
        if ($schema->hasTable(self::MARKER_TABLE)) {
            throw new RuntimeException('Disposable test database already contains the baseline marker.');
        }

        foreach (AzharilaundrySchemaContract::tableNames() as $table) {
            if ($schema->hasTable($table)) {
                throw new RuntimeException("Disposable baseline test database already contains {$table}.");
            }
        }
    }

    protected function tearDown(): void
    {
        if (env('AZHARILAUNDRY_MYSQL_DISPOSABLE') === '1'
            && str_starts_with(strtolower((string) config('database.connections.mysql.database')), 'azharilaundry_disposable')) {
            Schema::connection('mysql')->dropIfExists(self::MARKER_TABLE);
        }

        parent::tearDown();
    }

    public function test_empty_marker_from_interrupted_creation_is_repaired_for_forward_recovery(): void
    {
        Schema::connection('mysql')->create(self::MARKER_TABLE, function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->unsignedTinyInteger('id')->primary();
            $table->string('state', 30);
            $table->dateTime('created_at');
        });

        $schemaExists = AzharilaundrySchemaContract::prepareBaseline(DB::connection('mysql'), []);

        $this->assertFalse($schemaExists);
        $this->assertDatabaseHas(self::MARKER_TABLE, [
            'id' => 1,
            'state' => 'baseline_pending',
        ], 'mysql');
    }
}
