<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('layanan')) {
            throw new RuntimeException('Tabel layanan belum tersedia untuk menambahkan deskripsi dan status aktif.');
        }

        Schema::table('layanan', function (Blueprint $table): void {
            if (! Schema::hasColumn('layanan', 'deskripsi_layanan')) {
                $table->text('deskripsi_layanan')->nullable();
            }

            if (! Schema::hasColumn('layanan', 'status_layanan_aktif')) {
                $table->boolean('status_layanan_aktif')->default(true);
            }
        });
    }

    public function down(): void
    {
        // Service metadata is retained to avoid removing operational data on rollback.
    }
};
