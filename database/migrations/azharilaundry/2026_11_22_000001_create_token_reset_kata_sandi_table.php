<?php

use App\Support\Database\AzharilaundrySchemaContract;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection($this->getConnection());
        if ($connection->getSchemaBuilder()->hasTable('token_reset_kata_sandi')) {
            AzharilaundrySchemaContract::assertTokenResetSchema($connection);

            return;
        }

        $connection->getSchemaBuilder()->create('token_reset_kata_sandi', function (Blueprint $tabel): void {
            $tabel->engine = 'InnoDB';
            $tabel->charset = 'utf8mb4';
            $tabel->collation = 'utf8mb4_unicode_ci';
            $tabel->string('email', 100)->primary();
            $tabel->string('token', 100);
            $tabel->timestamp('created_at')->nullable();
        });

        AzharilaundrySchemaContract::assertTokenResetSchema($connection);
    }

    public function down(): void
    {
        // Tidak menghapus token/reset data secara otomatis.
    }
};
