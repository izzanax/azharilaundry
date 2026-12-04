<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AzharilaundryReadinessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        config(['cache.default' => 'array', 'queue.default' => 'sync']);
        DB::purge('sqlite');
    }

    public function test_readiness_requires_database_migration_state_but_liveness_does_not(): void
    {
        $this->get('/ready')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'not_ready']);

        $this->get('/up')->assertOk();
    }

    public function test_readiness_accepts_complete_migration_state_without_session_middleware(): void
    {
        Schema::connection('sqlite')->create('migrations', function (Blueprint $table): void {
            $table->id();
            $table->string('migration');
            $table->integer('batch');
        });
        DB::connection('sqlite')->table('migrations')->insert([
            ['migration' => '2026_11_22_000000_adopt_existing_azharilaundry_schema', 'batch' => 1],
            ['migration' => '2026_11_22_000001_create_token_reset_kata_sandi_table', 'batch' => 1],
            ['migration' => '2026_11_23_000001_add_description_and_active_status_to_layanan_table', 'batch' => 1],
            ['migration' => '2026_11_26_000001_make_transaksi_customer_index_non_unique', 'batch' => 1],
        ]);

        $this->get('/ready')
            ->assertOk()
            ->assertExactJson(['status' => 'ready']);

        $middleware = Route::getRoutes()->getByName('health.ready')->gatherMiddleware();
        $this->assertNotContains('web', $middleware);
        $this->assertNotContains('auth', $middleware);
    }

    public function test_readiness_rejects_a_pending_baseline_marker(): void
    {
        Schema::connection('sqlite')->create('migrations', function (Blueprint $table): void {
            $table->id();
            $table->string('migration');
            $table->integer('batch');
        });
        DB::connection('sqlite')->table('migrations')->insert([
            ['migration' => '2026_11_22_000000_adopt_existing_azharilaundry_schema', 'batch' => 1],
            ['migration' => '2026_11_22_000001_create_token_reset_kata_sandi_table', 'batch' => 1],
            ['migration' => '2026_11_23_000001_add_description_and_active_status_to_layanan_table', 'batch' => 1],
            ['migration' => '2026_11_26_000001_make_transaksi_customer_index_non_unique', 'batch' => 1],
        ]);
        Schema::connection('sqlite')->create('azharilaundry_baseline_pending', function (Blueprint $table): void {
            $table->id();
        });

        $this->get('/ready')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'not_ready']);
    }
}
