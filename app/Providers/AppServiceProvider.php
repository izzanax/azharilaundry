<?php

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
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
