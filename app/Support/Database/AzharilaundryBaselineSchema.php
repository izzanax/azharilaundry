<?php

namespace App\Support\Database;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

final class AzharilaundryBaselineSchema
{
    public static function createMissingTables(Connection $connection): void
    {
        if (! AzharilaundrySchemaContract::hasBaselineMarker($connection)) {
            AzharilaundrySchemaContract::assertExistingSchema($connection);

            return;
        }

        $schema = $connection->getSchemaBuilder();
        $existing = array_values(array_filter(
            AzharilaundrySchemaContract::tableNames(),
            $schema->hasTable(...),
        ));
        AzharilaundrySchemaContract::assertExistingTables($connection, $existing);

        $definitions = [
            'pengguna' => fn () => self::table($schema, 'pengguna', function (Blueprint $table): void {
                $table->bigIncrements('nomor_pengguna');
                $table->string('nama_lengkap', 150);
                $table->string('nama_pengguna', 80);
                $table->string('alamat_surel', 100)->nullable()->collation('utf8mb4_0900_ai_ci');
                $table->string('nilai_hash_kata_sandi', 100)->collation('utf8mb4_0900_ai_ci');
                $table->string('peran_pengguna', 20)->nullable()->collation('utf8mb4_0900_ai_ci');
                $table->boolean('status_akun_aktif')->default(true);
                $table->dateTime('alamat_surel_terverifikasi_pada')->nullable();
                $table->string('token_pengingat_sesi', 100)->nullable();
                self::createdUpdatedAt($table);
                $table->unique('nama_pengguna', 'uq_pengguna_nama_pengguna');
                $table->unique('alamat_surel', 'uq_pengguna_alamat_surel');
            }),
            'layanan' => fn () => self::table($schema, 'layanan', function (Blueprint $table): void {
                $table->bigIncrements('nomor_layanan');
                $table->string('nama_layanan', 120);
                $table->string('satuan_perhitungan', 10);
                $table->unsignedBigInteger('tarif_per_satuan_rupiah');
                $table->unsignedSmallInteger('lama_pengerjaan_hari');
                self::createdUpdatedAt($table);
                $table->text('deskripsi_layanan')->nullable();
                $table->boolean('status_layanan_aktif')->default(true);
                $table->unique('nama_layanan', 'uq_layanan_nama');
            }),
            'penghitung_nomor_transaksi' => fn () => self::table($schema, 'penghitung_nomor_transaksi', function (Blueprint $table): void {
                $table->date('tanggal_operasional')->primary();
                $table->unsignedInteger('nomor_terakhir_digunakan')->default(0);
                $table->dateTime('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            }),
            'pelanggan' => fn () => self::table($schema, 'pelanggan', function (Blueprint $table): void {
                $table->bigIncrements('nomor_pelanggan');
                $table->string('kode_pelanggan', 32);
                $table->string('nama_pelanggan', 150);
                $table->string('nomor_telepon', 30);
                $table->text('alamat_lengkap');
                $table->unsignedBigInteger('nomor_pengguna_pembuat');
                self::createdUpdatedAt($table);
                $table->unique('kode_pelanggan', 'uq_pelanggan_kode');
                $table->index('nomor_pengguna_pembuat', 'ix_pelanggan_pengguna_pembuat');
                self::foreign($table, 'nomor_pengguna_pembuat', 'pengguna', 'nomor_pengguna', 'fk_pelanggan_pengguna_pembuat');
            }, 'utf8mb4_0900_ai_ci'),
            'transaksi' => fn () => self::table($schema, 'transaksi', function (Blueprint $table): void {
                $table->bigIncrements('nomor_urutan_transaksi');
                $table->string('kode_transaksi', 40);
                $table->unsignedBigInteger('nomor_pelanggan');
                $table->unsignedBigInteger('nomor_pengguna_pembuat');
                $table->unsignedBigInteger('nomor_pengguna_kasir_penanggung_jawab')->nullable();
                $table->unsignedBigInteger('nomor_pengguna_pencatat')->nullable();
                $table->dateTime('waktu_transaksi');
                $table->date('tanggal_estimasi_selesai');
                $table->dateTime('estimasi_dikunci_pada')->nullable();
                $table->string('status_laundry', 30)->default('diproses');
                $table->string('status_pembayaran', 20)->default('belum_dibayar');
                $table->unsignedBigInteger('total_tagihan_rupiah');
                $table->string('kunci_pencegah_pengiriman_transaksi_ganda', 100);
                $table->dateTime('waktu_pengambilan')->nullable();
                $table->string('nama_pelanggan_saat_transaksi', 150);
                $table->string('nomor_telepon_pelanggan_saat_transaksi', 30);
                $table->text('alamat_pelanggan_saat_transaksi');
                self::createdUpdatedAt($table);
                $table->unique('kode_transaksi', 'uq_transaksi_kode');
                $table->index('nomor_pelanggan', 'ix_transaksi_nomor_pelanggan');
                $table->unique('kunci_pencegah_pengiriman_transaksi_ganda', 'uq_transaksi_kunci_idempotensi');
                $table->index(['nomor_pengguna_pembuat', 'waktu_transaksi'], 'ix_transaksi_pembuat_waktu');
                $table->index(['nomor_pengguna_kasir_penanggung_jawab', 'status_laundry', 'status_pembayaran'], 'ix_transaksi_penanggung_jawab_status');
                $table->index('tanggal_estimasi_selesai', 'ix_transaksi_estimasi');
                $table->index('nomor_pengguna_pencatat', 'fk_transaksi_pengguna_pencatat');
                self::foreign($table, 'nomor_pelanggan', 'pelanggan', 'nomor_pelanggan', 'fk_transaksi_pelanggan');
                self::foreign($table, 'nomor_pengguna_pembuat', 'pengguna', 'nomor_pengguna', 'fk_transaksi_pengguna_pembuat');
                self::foreign($table, 'nomor_pengguna_kasir_penanggung_jawab', 'pengguna', 'nomor_pengguna', 'fk_transaksi_pengguna_penanggung_jawab');
                self::foreign($table, 'nomor_pengguna_pencatat', 'pengguna', 'nomor_pengguna', 'fk_transaksi_pengguna_pencatat');
            }),
            'rincian_transaksi' => fn () => self::table($schema, 'rincian_transaksi', function (Blueprint $table): void {
                $table->bigIncrements('nomor_rincian_transaksi');
                $table->unsignedBigInteger('nomor_urutan_transaksi');
                $table->unsignedBigInteger('nomor_layanan');
                $table->string('nama_layanan_saat_transaksi', 120);
                $table->string('satuan_saat_transaksi', 10);
                $table->unsignedInteger('jumlah_layanan');
                $table->unsignedBigInteger('tarif_satuan_saat_transaksi_rupiah');
                $table->unsignedSmallInteger('lama_pengerjaan_saat_transaksi_hari');
                $table->unsignedBigInteger('subtotal_rupiah');
                $table->dateTime('dibuat_pada')->useCurrent();
                $table->index('nomor_urutan_transaksi', 'ix_rincian_transaksi_induk');
                $table->index('nomor_layanan', 'ix_rincian_layanan');
                self::foreign($table, 'nomor_layanan', 'layanan', 'nomor_layanan', 'fk_rincian_layanan');
                self::foreign($table, 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi', 'fk_rincian_transaksi_induk');
            }),
            'pembayaran' => fn () => self::table($schema, 'pembayaran', function (Blueprint $table): void {
                $table->bigIncrements('nomor_pembayaran');
                $table->unsignedBigInteger('nomor_urutan_transaksi');
                $table->unsignedBigInteger('jumlah_tagihan_dibayar_rupiah');
                $table->unsignedBigInteger('uang_diterima_rupiah');
                $table->unsignedBigInteger('uang_kembalian_rupiah');
                $table->string('metode_pembayaran', 12)->default('tunai');
                $table->unsignedBigInteger('nomor_pengguna_penerima_uang');
                $table->unsignedBigInteger('nomor_pengguna_pencatat_pembayaran');
                $table->dateTime('waktu_penerimaan_uang');
                $table->string('status_catatan_pembayaran', 20)->default('sah');
                $table->string('kunci_pencegah_pencatatan_pembayaran_ganda', 100)->nullable();
                $table->unsignedBigInteger('nomor_transaksi_pembayaran_efektif')
                    ->nullable()
                    ->storedAs("CASE WHEN `status_catatan_pembayaran` = 'sah' THEN `nomor_urutan_transaksi` ELSE NULL END");
                self::createdUpdatedAt($table);
                $table->unique('kunci_pencegah_pencatatan_pembayaran_ganda', 'uq_pembayaran_kunci_idempotensi');
                $table->unique('nomor_transaksi_pembayaran_efektif', 'uq_pembayaran_satu_catatan_efektif');
                $table->index('nomor_urutan_transaksi', 'ix_pembayaran_transaksi');
                $table->index('waktu_penerimaan_uang', 'ix_pembayaran_waktu_penerimaan');
                $table->index('nomor_pengguna_penerima_uang', 'fk_pembayaran_pengguna_penerima');
                $table->index('nomor_pengguna_pencatat_pembayaran', 'fk_pembayaran_pengguna_pencatat');
                self::foreign($table, 'nomor_pengguna_pencatat_pembayaran', 'pengguna', 'nomor_pengguna', 'fk_pembayaran_pengguna_pencatat');
                self::foreign($table, 'nomor_pengguna_penerima_uang', 'pengguna', 'nomor_pengguna', 'fk_pembayaran_pengguna_penerima');
                self::foreign($table, 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi', 'fk_pembayaran_transaksi');
            }),
            'penerbitan_nota' => fn () => self::table($schema, 'penerbitan_nota', function (Blueprint $table): void {
                $table->bigIncrements('nomor_penerbitan_nota');
                $table->unsignedBigInteger('nomor_urutan_transaksi');
                $table->string('jenis_nota', 20);
                $table->unsignedInteger('nomor_terbitan');
                $table->boolean('penanda_nota_salinan')->default(false);
                $table->unsignedBigInteger('nomor_pengguna_peminta');
                $table->dateTime('waktu_permintaan_cetak');
                $table->string('ukuran_kertas', 5)->default('80mm');
                $table->json('data_nota_pada_saat_penerbitan');
                $table->unique(['nomor_urutan_transaksi', 'jenis_nota', 'nomor_terbitan'], 'uq_penerbitan_nota_urutan_jenis');
                $table->index(['nomor_pengguna_peminta', 'waktu_permintaan_cetak'], 'ix_penerbitan_nota_peminta_waktu');
                self::foreign($table, 'nomor_pengguna_peminta', 'pengguna', 'nomor_pengguna', 'fk_penerbitan_nota_pengguna');
                self::foreign($table, 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi', 'fk_penerbitan_nota_transaksi');
            }),
            'riwayat_penugasan_transaksi' => fn () => self::table($schema, 'riwayat_penugasan_transaksi', function (Blueprint $table): void {
                $table->bigIncrements('nomor_riwayat_penugasan');
                $table->unsignedBigInteger('nomor_urutan_transaksi');
                $table->unsignedBigInteger('nomor_pengguna_kasir_yang_ditugaskan');
                $table->string('sumber_penugasan', 30);
                $table->unsignedBigInteger('nomor_pengguna_admin_pemberi_penugasan')->nullable();
                $table->dateTime('waktu_penugasan');
                $table->unsignedBigInteger('nomor_pengguna_admin_pencabut_penugasan')->nullable();
                $table->dateTime('waktu_pencabutan_penugasan')->nullable();
                $table->text('alasan_perubahan_penugasan')->nullable();
                $table->string('status_penugasan', 20)->default('aktif');
                $table->unsignedBigInteger('nomor_transaksi_penugasan_aktif')
                    ->nullable()
                    ->storedAs("CASE WHEN `status_penugasan` = 'aktif' THEN `nomor_urutan_transaksi` ELSE NULL END");
                self::createdUpdatedAt($table);
                $table->unique('nomor_transaksi_penugasan_aktif', 'uq_satu_penugasan_aktif_per_transaksi');
                $table->index(['nomor_pengguna_kasir_yang_ditugaskan', 'status_penugasan'], 'ix_penugasan_kasir_status');
                $table->index('nomor_urutan_transaksi', 'fk_penugasan_transaksi');
                $table->index('nomor_pengguna_admin_pemberi_penugasan', 'fk_penugasan_admin_pemberi');
                $table->index('nomor_pengguna_admin_pencabut_penugasan', 'fk_penugasan_admin_pencabut');
                self::foreign($table, 'nomor_pengguna_admin_pemberi_penugasan', 'pengguna', 'nomor_pengguna', 'fk_penugasan_admin_pemberi');
                self::foreign($table, 'nomor_pengguna_admin_pencabut_penugasan', 'pengguna', 'nomor_pengguna', 'fk_penugasan_admin_pencabut');
                self::foreign($table, 'nomor_pengguna_kasir_yang_ditugaskan', 'pengguna', 'nomor_pengguna', 'fk_penugasan_kasir');
                self::foreign($table, 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi', 'fk_penugasan_transaksi');
            }),
            'riwayat_perubahan_status_laundry' => fn () => self::table($schema, 'riwayat_perubahan_status_laundry', function (Blueprint $table): void {
                $table->bigIncrements('nomor_riwayat_status_laundry');
                $table->unsignedBigInteger('nomor_urutan_transaksi');
                $table->string('status_sebelumnya', 30)->nullable();
                $table->string('status_sesudahnya', 30);
                $table->unsignedBigInteger('nomor_pengguna_pengubah');
                $table->text('alasan_perubahan')->nullable();
                $table->dateTime('waktu_perubahan');
                $table->index(['nomor_urutan_transaksi', 'waktu_perubahan'], 'ix_riwayat_status_transaksi_waktu');
                $table->index('nomor_pengguna_pengubah', 'fk_riwayat_status_pengguna');
                self::foreign($table, 'nomor_pengguna_pengubah', 'pengguna', 'nomor_pengguna', 'fk_riwayat_status_pengguna');
                self::foreign($table, 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi', 'fk_riwayat_status_transaksi');
            }),
            'riwayat_perubahan_estimasi' => fn () => self::table($schema, 'riwayat_perubahan_estimasi', function (Blueprint $table): void {
                $table->bigIncrements('nomor_riwayat_estimasi');
                $table->unsignedBigInteger('nomor_urutan_transaksi');
                $table->date('tanggal_estimasi_sebelumnya')->nullable();
                $table->date('tanggal_estimasi_baru');
                $table->text('alasan_perubahan')->nullable();
                $table->unsignedBigInteger('nomor_pengguna_pengubah');
                $table->dateTime('waktu_perubahan');
                $table->index(['nomor_urutan_transaksi', 'waktu_perubahan'], 'ix_riwayat_estimasi_transaksi_waktu');
                $table->index('nomor_pengguna_pengubah', 'fk_riwayat_estimasi_pengguna');
                self::foreign($table, 'nomor_pengguna_pengubah', 'pengguna', 'nomor_pengguna', 'fk_riwayat_estimasi_pengguna');
                self::foreign($table, 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi', 'fk_riwayat_estimasi_transaksi');
            }, 'utf8mb4_0900_ai_ci'),
            'riwayat_koreksi_pembayaran' => fn () => self::table($schema, 'riwayat_koreksi_pembayaran', function (Blueprint $table): void {
                $table->bigIncrements('nomor_riwayat_koreksi_pembayaran');
                $table->unsignedBigInteger('nomor_pembayaran');
                $table->string('status_pembayaran_sebelumnya', 20)->nullable();
                $table->string('status_pembayaran_sesudahnya', 20)->nullable();
                $table->unsignedBigInteger('jumlah_rupiah_sebelumnya')->nullable();
                $table->unsignedBigInteger('jumlah_rupiah_sesudahnya')->nullable();
                $table->text('alasan_koreksi');
                $table->string('kode_pengecualian_koreksi', 20)->nullable();
                $table->unsignedBigInteger('nomor_pengguna_pengoreksi');
                $table->dateTime('waktu_koreksi');
                $table->index(['nomor_pembayaran', 'waktu_koreksi'], 'ix_koreksi_pembayaran_nomor_waktu');
                $table->index('nomor_pengguna_pengoreksi', 'fk_koreksi_pembayaran_pengguna');
                self::foreign($table, 'nomor_pembayaran', 'pembayaran', 'nomor_pembayaran', 'fk_koreksi_pembayaran_pembayaran');
                self::foreign($table, 'nomor_pengguna_pengoreksi', 'pengguna', 'nomor_pengguna', 'fk_koreksi_pembayaran_pengguna');
            }),
            'catatan_rekonsiliasi_pembayaran' => fn () => self::table($schema, 'catatan_rekonsiliasi_pembayaran', function (Blueprint $table): void {
                $table->bigIncrements('nomor_catatan_rekonsiliasi');
                $table->unsignedBigInteger('nomor_urutan_transaksi')->nullable();
                $table->unsignedBigInteger('nomor_pembayaran')->nullable();
                $table->unsignedBigInteger('nomor_pengguna_kasir_penerima_uang');
                $table->unsignedBigInteger('nomor_pengguna_admin_pemeriksa');
                $table->unsignedBigInteger('jumlah_uang_diterima_rupiah');
                $table->dateTime('waktu_penerimaan_sebenarnya');
                $table->string('referensi_catatan_insiden', 100)->nullable();
                $table->text('alasan_pemeriksaan');
                $table->text('hasil_pemeriksaan');
                $table->dateTime('dicatat_pada')->useCurrent();
                $table->index('nomor_urutan_transaksi', 'ix_rekonsiliasi_transaksi');
                $table->index('nomor_pembayaran', 'ix_rekonsiliasi_pembayaran');
                $table->index('nomor_pengguna_kasir_penerima_uang', 'fk_rekonsiliasi_kasir_penerima');
                $table->index('nomor_pengguna_admin_pemeriksa', 'fk_rekonsiliasi_admin_pemeriksa');
                self::foreign($table, 'nomor_pengguna_admin_pemeriksa', 'pengguna', 'nomor_pengguna', 'fk_rekonsiliasi_admin_pemeriksa');
                self::foreign($table, 'nomor_pengguna_kasir_penerima_uang', 'pengguna', 'nomor_pengguna', 'fk_rekonsiliasi_kasir_penerima');
                self::foreign($table, 'nomor_pembayaran', 'pembayaran', 'nomor_pembayaran', 'fk_rekonsiliasi_pembayaran');
                self::foreign($table, 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi', 'fk_rekonsiliasi_transaksi');
            }, 'utf8mb4_0900_ai_ci'),
            'bantuan_penggantian_kata_sandi_kasir' => fn () => self::table($schema, 'bantuan_penggantian_kata_sandi_kasir', function (Blueprint $table): void {
                $table->bigIncrements('nomor_bantuan_penggantian_kata_sandi');
                $table->unsignedBigInteger('nomor_pengguna_kasir');
                $table->unsignedBigInteger('nomor_pengguna_admin_penerbit');
                $table->string('nilai_hash_kode_penggantian', 100)->collation('utf8mb4_0900_ai_ci');
                $table->dateTime('berlaku_sampai');
                $table->dateTime('digunakan_pada')->nullable();
                $table->dateTime('dibatalkan_pada')->nullable();
                $table->unsignedSmallInteger('jumlah_percobaan_gagal')->default(0);
                $table->dateTime('dibuat_pada')->useCurrent();
                $table->dateTime('diperbarui_pada')->nullable()->useCurrentOnUpdate();
                $table->index(['nomor_pengguna_kasir', 'digunakan_pada', 'dibatalkan_pada', 'berlaku_sampai'], 'ix_bantuan_kata_sandi_kasir_aktif');
                $table->index('nomor_pengguna_admin_penerbit', 'fk_bantuan_kata_sandi_admin');
                self::foreign($table, 'nomor_pengguna_admin_penerbit', 'pengguna', 'nomor_pengguna', 'fk_bantuan_kata_sandi_admin');
                self::foreign($table, 'nomor_pengguna_kasir', 'pengguna', 'nomor_pengguna', 'fk_bantuan_kata_sandi_kasir');
            }, 'utf8mb4_0900_ai_ci'),
            'catatan_aktivitas_pengguna' => fn () => self::table($schema, 'catatan_aktivitas_pengguna', function (Blueprint $table): void {
                $table->bigIncrements('nomor_catatan_aktivitas');
                $table->unsignedBigInteger('nomor_pengguna_pelaku')->nullable();
                $table->string('nama_tindakan', 100);
                $table->string('jenis_data_sasaran', 100);
                $table->unsignedBigInteger('nomor_data_sasaran')->nullable();
                $table->json('data_sebelumnya')->nullable();
                $table->json('data_sesudahnya')->nullable();
                $table->text('alasan_tindakan')->nullable();
                $table->string('nomor_permintaan', 100)->nullable();
                $table->dateTime('waktu_aktivitas');
                $table->index(['nomor_pengguna_pelaku', 'waktu_aktivitas'], 'ix_catatan_aktivitas_pengguna_waktu');
                $table->index(['jenis_data_sasaran', 'nomor_data_sasaran'], 'ix_catatan_aktivitas_sasaran');
                self::foreign($table, 'nomor_pengguna_pelaku', 'pengguna', 'nomor_pengguna', 'fk_catatan_aktivitas_pengguna');
            }, 'utf8mb4_0900_ai_ci'),
            'catatan_operasional' => fn () => self::table($schema, 'catatan_operasional', function (Blueprint $table): void {
                $table->bigIncrements('nomor_catatan_operasional');
                $table->unsignedBigInteger('nomor_urutan_transaksi')->nullable();
                $table->unsignedBigInteger('nomor_pengguna_pencatat');
                $table->string('jenis_catatan', 50);
                $table->text('isi_catatan');
                $table->dateTime('waktu_pencatatan');
                $table->index(['nomor_urutan_transaksi', 'waktu_pencatatan'], 'ix_catatan_operasional_transaksi_waktu');
                $table->index('nomor_pengguna_pencatat', 'fk_catatan_operasional_pengguna');
                self::foreign($table, 'nomor_pengguna_pencatat', 'pengguna', 'nomor_pengguna', 'fk_catatan_operasional_pengguna');
                self::foreign($table, 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi', 'fk_catatan_operasional_transaksi');
            }, 'utf8mb4_0900_ai_ci'),
            'riwayat_perubahan_data_pelanggan' => fn () => self::table($schema, 'riwayat_perubahan_data_pelanggan', function (Blueprint $table): void {
                $table->bigIncrements('nomor_riwayat_perubahan_pelanggan');
                $table->unsignedBigInteger('nomor_pelanggan');
                $table->string('nama_data_yang_diubah', 50);
                $table->text('nilai_sebelumnya')->nullable();
                $table->text('nilai_sesudahnya');
                $table->text('alasan_perubahan');
                $table->unsignedBigInteger('nomor_pengguna_pengubah');
                $table->dateTime('waktu_perubahan');
                $table->index(['nomor_pelanggan', 'waktu_perubahan'], 'ix_riwayat_pelanggan_nomor_waktu');
                $table->index('nomor_pengguna_pengubah', 'fk_riwayat_pelanggan_pengguna');
                self::foreign($table, 'nomor_pelanggan', 'pelanggan', 'nomor_pelanggan', 'fk_riwayat_pelanggan_pelanggan');
                self::foreign($table, 'nomor_pengguna_pengubah', 'pengguna', 'nomor_pengguna', 'fk_riwayat_pelanggan_pengguna');
            }),
        ];

        foreach ($definitions as $name => $create) {
            if (! $schema->hasTable($name)) {
                $create();
            }
        }

        AzharilaundrySchemaContract::assertExistingSchema($connection);
    }

    private static function table(Builder $schema, string $name, Closure $definition, ?string $collation = null): void
    {
        $schema->create($name, function (Blueprint $table) use ($definition, $collation): void {
            $table->engine = 'InnoDB';
            if ($collation !== null) {
                $table->charset = 'utf8mb4';
                $table->collation = $collation;
            }

            $definition($table);
        });
    }

    private static function createdUpdatedAt(Blueprint $table): void
    {
        $table->dateTime('dibuat_pada')->useCurrent();
        $table->dateTime('diperbarui_pada')->nullable()->useCurrentOnUpdate();
    }

    private static function foreign(Blueprint $table, string $column, string $referencedTable, string $referencedColumn, string $name): void
    {
        $table->foreign($column, $name)
            ->references($referencedColumn)
            ->on($referencedTable)
            ->restrictOnDelete()
            ->restrictOnUpdate();
    }
}
