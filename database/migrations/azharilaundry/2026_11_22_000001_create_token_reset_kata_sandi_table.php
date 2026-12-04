<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('token_reset_kata_sandi')) {
            return;
        }

        Schema::create('token_reset_kata_sandi', function (Blueprint $tabel): void {
            $tabel->string('email', 100)->primary();
            $tabel->string('token', 100);
            $tabel->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        // Tidak menghapus token/reset data secara otomatis.
    }
};
