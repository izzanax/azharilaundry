<?php

use App\Console\Commands\AzharilaundryMigrate;
use App\Console\Commands\InisialisasiLayananAwal;
use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\PastikanPeran;
use App\Http\Middleware\PastikanSesiAktif;
use App\Support\Database\AzharilaundrySchemaContract;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::get('/ready', function () {
                try {
                    $connection = DB::connection();
                    $connection->selectOne('SELECT 1');
                    $migrationTable = (string) config('database.migrations.table', 'migrations');

                    if ($migrationTable !== 'migrations'
                        || ! $connection->getSchemaBuilder()->hasTable($migrationTable)) {
                        throw new RuntimeException('Repository migration belum tersedia.');
                    }

                    if (AzharilaundrySchemaContract::hasBaselineMarker($connection)) {
                        throw new RuntimeException('Baseline Azharilaundry masih pending.');
                    }

                    $requiredMigrations = [
                        '2026_11_22_000000_adopt_existing_azharilaundry_schema',
                        '2026_11_22_000001_create_token_reset_kata_sandi_table',
                        '2026_11_23_000001_add_description_and_active_status_to_layanan_table',
                        '2026_11_26_000001_make_transaksi_customer_index_non_unique',
                    ];
                    if (config('cache.default') === 'database') {
                        $requiredMigrations[] = '0001_01_01_000001_create_cache_table';
                    }
                    if (config('queue.default') === 'database') {
                        $requiredMigrations[] = '0001_01_01_000002_create_jobs_table';
                    }

                    $recordedMigrations = $connection->table($migrationTable)
                        ->whereIn('migration', $requiredMigrations)
                        ->pluck('migration')
                        ->all();
                    if (array_diff($requiredMigrations, $recordedMigrations) !== []) {
                        throw new RuntimeException('Migration resmi Azharilaundry belum lengkap.');
                    }
                } catch (Throwable $exception) {
                    report($exception);

                    return response()->json(['status' => 'not_ready'], 503);
                }

                return response()->json(['status' => 'ready']);
            })->name('health.ready');
        },
    )
    ->withCommands([
        AzharilaundryMigrate::class,
        InisialisasiLayananAwal::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->trimStrings(except: ['nomor_telepon']);
        $middleware->alias([
            'auth.session' => PastikanSesiAktif::class,
        ]);

        $middleware->alias([
            'akun.aktif' => PastikanAkunAktif::class,
            'peran' => PastikanPeran::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('masuk'));
        $middleware->appendToGroup('web', PastikanAkunAktif::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash([
            'kata_sandi',
            'kata_sandi_confirmation',
            'kata_sandi_lama',
            'kata_sandi_baru',
            'kata_sandi_baru_confirmation',
            'kode',
            'password',
            'password_confirmation',
        ]);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
