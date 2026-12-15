<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function buatSchemaQc2(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);

        $schema = $this->app['db']->connection()->getSchemaBuilder();

        $schema->create('pengguna', function ($table): void {
            $table->bigIncrements('nomor_pengguna');
            $table->string('nama_lengkap', 150);
            $table->string('nama_pengguna', 80)->unique();
            $table->string('alamat_surel', 100)->nullable()->unique();
            $table->dateTime('alamat_surel_terverifikasi_pada')->nullable();
            $table->string('nilai_hash_kata_sandi', 100);
            $table->string('peran_pengguna', 10);
            $table->boolean('status_akun_aktif')->default(true);
            $table->boolean('wajib_ganti_kata_sandi')->default(false);
            $table->string('token_pengingat_sesi', 100)->nullable();
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
        });

        $schema->create('bantuan_penggantian_kata_sandi_kasir', function ($table): void {
            $table->bigIncrements('nomor_bantuan_penggantian_kata_sandi');
            $table->unsignedBigInteger('nomor_pengguna_kasir');
            $table->unsignedBigInteger('nomor_pengguna_admin_penerbit');
            $table->string('nilai_hash_kode_penggantian', 100);
            $table->dateTime('berlaku_sampai');
            $table->dateTime('digunakan_pada')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->unsignedSmallInteger('jumlah_percobaan_gagal')->default(0);
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
        });

        $schema->create('layanan', function ($table): void {
            $table->bigIncrements('nomor_layanan');
            $table->string('nama_layanan', 120)->unique();
            $table->text('deskripsi_layanan')->nullable();
            $table->string('satuan_perhitungan', 10);
            $table->unsignedBigInteger('tarif_per_satuan_rupiah');
            $table->unsignedSmallInteger('lama_pengerjaan_hari');
            $table->boolean('status_layanan_aktif')->default(true);
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
        });

        $schema->create('transaksi', function ($table): void {
            $table->bigIncrements('nomor_urutan_transaksi');
            $table->string('kode_transaksi', 24)->unique();
            $table->unsignedBigInteger('nomor_pelanggan_asal')->nullable();
            $table->string('kode_pelanggan', 32);
            $table->string('nama_pelanggan', 150);
            $table->string('nomor_telepon_pelanggan', 30);
            $table->text('alamat_pelanggan');
            $table->unsignedBigInteger('nomor_pengguna_pembuat_pelanggan')->nullable();
            $table->dateTime('pelanggan_dibuat_pada')->nullable();
            $table->dateTime('pelanggan_diperbarui_pada')->nullable();
            $table->string('nama_pelanggan_saat_transaksi', 150);
            $table->string('nomor_telepon_pelanggan_saat_transaksi', 30);
            $table->text('alamat_pelanggan_saat_transaksi');
            $table->unsignedBigInteger('nomor_pengguna_pembuat');
            $table->unsignedBigInteger('nomor_pengguna_kasir_penanggung_jawab')->nullable();
            $table->unsignedBigInteger('nomor_pengguna_pencatat')->nullable();
            $table->dateTime('waktu_transaksi');
            $table->date('tanggal_estimasi_selesai');
            $table->dateTime('estimasi_dikunci_pada')->nullable();
            $table->string('status_laundry', 16)->default('diproses');
            $table->string('status_pembayaran', 16)->default('belum_dibayar');
            $table->unsignedBigInteger('total_tagihan_rupiah');
            $table->dateTime('waktu_pengambilan')->nullable();
            $table->string('kunci_pencegah_pengiriman_transaksi_ganda', 36)->unique();
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
        });

        $schema->create('rincian_transaksi', function ($table): void {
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
        });

        $schema->create('penghitung_nomor_transaksi', function ($table): void {
            $table->date('tanggal_operasional')->primary();
            $table->unsignedInteger('nomor_terakhir_digunakan')->default(0);
            $table->dateTime('diperbarui_pada')->useCurrent();
        });

        $schema->create('pembayaran', function ($table): void {
            $table->bigIncrements('nomor_pembayaran');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->unsignedBigInteger('jumlah_tagihan_dibayar_rupiah');
            $table->unsignedBigInteger('uang_diterima_rupiah');
            $table->unsignedBigInteger('uang_kembalian_rupiah')->storedAs('uang_diterima_rupiah - jumlah_tagihan_dibayar_rupiah');
            $table->string('metode_pembayaran', 10)->default('tunai');
            $table->unsignedBigInteger('nomor_pengguna_penerima_uang');
            $table->unsignedBigInteger('nomor_pengguna_pencatat_pembayaran');
            $table->dateTime('waktu_penerimaan_uang');
            $table->string('status_catatan_pembayaran', 10)->default('sah');
            $table->string('kunci_pencegah_pencatatan_pembayaran_ganda', 36)->unique();
            $table->unsignedBigInteger('nomor_transaksi_pembayaran_efektif')->nullable()
                ->storedAs("CASE WHEN status_catatan_pembayaran = 'sah' THEN nomor_urutan_transaksi ELSE NULL END");
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
            $table->unique('nomor_transaksi_pembayaran_efektif', 'uq_pembayaran_satu_catatan_efektif');
        });

        $schema->create('penerbitan_nota', function ($table): void {
            $table->bigIncrements('nomor_penerbitan_nota');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->string('jenis_nota', 16);
            $table->unsignedInteger('nomor_terbitan');
            $table->boolean('penanda_nota_salinan')->storedAs('nomor_terbitan > 1');
            $table->unsignedBigInteger('nomor_pengguna_peminta');
            $table->dateTime('waktu_permintaan_cetak');
            $table->string('ukuran_kertas', 10)->default('80mm');
            $table->json('data_nota_pada_saat_penerbitan');
            $table->unique(['nomor_urutan_transaksi', 'jenis_nota', 'nomor_terbitan'], 'uq_penerbitan_nota_urutan_jenis');
        });

        $schema->create('riwayat_transaksi', function ($table): void {
            $table->bigIncrements('nomor_riwayat_transaksi');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->string('jenis_peristiwa', 16);
            $table->string('status_sebelumnya', 16)->nullable();
            $table->string('status_sesudahnya', 16)->nullable();
            $table->date('estimasi_sebelumnya')->nullable();
            $table->date('estimasi_sesudahnya')->nullable();
            $table->text('alasan_perubahan')->nullable();
            $table->unsignedBigInteger('nomor_pengguna_pengubah');
            $table->dateTime('waktu_perubahan');
        });

        $schema->create('penugasan_transaksi', function ($table): void {
            $table->bigIncrements('nomor_penugasan_transaksi');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->unsignedBigInteger('nomor_pengguna_kasir');
            $table->unsignedBigInteger('nomor_pengguna_admin_pemberi');
            $table->dateTime('waktu_penugasan');
            $table->string('status_penugasan', 10)->default('aktif');
            $table->unsignedBigInteger('nomor_pengguna_admin_pencabut')->nullable();
            $table->dateTime('waktu_pencabutan')->nullable();
            $table->text('alasan_pencabutan')->nullable();
            $table->unsignedBigInteger('nomor_transaksi_penugasan_aktif')->nullable()
                ->storedAs("CASE WHEN status_penugasan = 'aktif' THEN nomor_urutan_transaksi ELSE NULL END");
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
            $table->unique('nomor_transaksi_penugasan_aktif', 'uq_penugasan_transaksi_satu_aktif');
        });

        $schema->create('catatan_aktivitas_pengguna', function ($table): void {
            $table->bigIncrements('nomor_catatan_aktivitas');
            $table->unsignedBigInteger('nomor_pengguna_pelaku')->nullable();
            $table->string('nama_tindakan', 100);
            $table->string('jenis_data_sasaran', 100);
            $table->unsignedBigInteger('nomor_data_sasaran')->nullable();
            $table->unsignedBigInteger('nomor_urutan_transaksi_terkait')->nullable();
            $table->unsignedBigInteger('nomor_pembayaran_terkait')->nullable();
            $table->unsignedBigInteger('nomor_pengguna_kasir_penerima_uang')->nullable();
            $table->unsignedBigInteger('jumlah_uang_diterima_rupiah')->nullable();
            $table->dateTime('waktu_penerimaan_sebenarnya')->nullable();
            $table->string('referensi_catatan_insiden', 100)->nullable();
            $table->text('hasil_pemeriksaan')->nullable();
            $table->string('status_pembayaran_sebelumnya', 16)->nullable();
            $table->string('status_pembayaran_sesudahnya', 16)->nullable();
            $table->unsignedBigInteger('jumlah_rupiah_sebelumnya')->nullable();
            $table->unsignedBigInteger('jumlah_rupiah_sesudahnya')->nullable();
            $table->string('kode_pengecualian_koreksi', 30)->nullable();
            $table->json('data_sebelumnya')->nullable();
            $table->json('data_sesudahnya')->nullable();
            $table->text('alasan_tindakan')->nullable();
            $table->string('nomor_permintaan', 100)->nullable();
            $table->dateTime('waktu_aktivitas');
        });

        $schema->create('migrations', function ($table): void {
            $table->increments('id');
            $table->string('migration', 100);
            $table->integer('batch');
        });
    }
}
