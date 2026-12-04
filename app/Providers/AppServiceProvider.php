<?php

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $pengenal = mb_strtolower(trim((string) $request->input('pengenal', '')));
            $identityKey = hash('sha256', $pengenal);

            return [
                Limit::perMinute(5)->by('login-identitas|'.$identityKey),
                Limit::perMinute(20)->by('login-ip|'.$request->ip()),
            ];
        });

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if (in_array($event->command, [
                'migrate',
                'migrate:install',
                'migrate:rollback',
                'migrate:reset',
                'migrate:refresh',
                'migrate:fresh',
                'db:wipe',
                'db:seed',
            ], true)) {
                throw new RuntimeException('Gunakan php artisan azharilaundry:migrate untuk operasi database resmi.');
            }
        });
    }
}
