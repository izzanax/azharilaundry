<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengguna')) {
            throw new RuntimeException('Tabel pengguna tidak ditemukan.');
        }

        if (Schema::hasColumn('pengguna', 'wajib_ganti_kata_sandi')) {
            return;
        }

        Schema::table('pengguna', function (Blueprint $table): void {
            $table->boolean('wajib_ganti_kata_sandi')->default(false)->after('status_akun_aktif');
        });
    }

    public function down(): void
    {
        // Kolom status kredensial tidak dihapus otomatis agar data akun tetap terlindungi.
    }
};
