<?php

use App\Http\Controllers\AdminPenggunaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\OperasionalTransaksiController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PemulihanKataSandiController;
use App\Http\Controllers\ProfilKasirController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [MasukController::class, 'tampilkan'])->name('masuk');
    Route::post('/masuk', [MasukController::class, 'proses'])
        ->middleware('throttle:login')
        ->name('masuk.proses');
    Route::get('/reset-kasir', [PemulihanKataSandiController::class, 'formulirKasir'])->name('kasir.reset.form');
    Route::post('/reset-kasir', [PemulihanKataSandiController::class, 'resetKasir'])
        ->middleware('throttle:5,1')
        ->name('kasir.reset');
});

Route::middleware(['auth', 'auth.session', 'akun.aktif'])->group(function (): void {
    Route::get('/', [DashboardController::class, 'indeks'])->middleware('peran:kasir,admin,owner')->name('beranda');
    Route::post('/keluar', [MasukController::class, 'keluar'])->name('keluar');
    Route::middleware('peran:kasir')->group(function (): void {
        Route::get('/kasir/profil', [ProfilKasirController::class, 'profil'])->name('kasir.profil');
        Route::put('/kasir/profil/surel', [ProfilKasirController::class, 'ubahSurel'])->name('kasir.profil.surel');
        Route::put('/kasir/profil/kata-sandi', [ProfilKasirController::class, 'ubahKataSandi'])->name('kasir.profil.kata-sandi');
    });
    Route::get('/layanan', [LayananController::class, 'indeks'])->middleware('peran:kasir,admin,owner')->name('layanan.index');
    Route::get('/layanan/{layanan}', [LayananController::class, 'detail'])->middleware('peran:kasir,admin,owner')->name('layanan.detail');
    Route::middleware('peran:admin,owner')->prefix('/laporan')->name('laporan.')->group(function (): void {
        Route::get('/', [LaporanController::class, 'indeks'])->name('index');
        Route::get('/transaksi.csv', [LaporanController::class, 'csv'])->name('csv');
    });
    Route::get('/transaksi', [OperasionalTransaksiController::class, 'indeks'])->middleware('peran:kasir,admin,owner')->name('transaksi.index');
    Route::get('/transaksi/nomor/{kode}', [OperasionalTransaksiController::class, 'lihatDenganNomor'])->middleware('peran:kasir,admin,owner')->name('transaksi.detail');
    Route::get('/transaksi/nomor/{kode}/nota/preview', [NotaController::class, 'pratinjau'])->middleware('peran:kasir,admin,owner')->name('nota.preview');
    Route::post('/transaksi/nomor/{kode}/nota/terbitkan', [NotaController::class, 'terbitkan'])->middleware('peran:kasir,admin,owner')->name('nota.terbitkan');
    Route::get('/transaksi/nomor/{kode}/nota', [NotaController::class, 'riwayat'])->middleware('peran:kasir,admin,owner')->name('nota.riwayat');
    Route::get('/transaksi/nomor/{kode}/nota/riwayat/{penerbitan}', [NotaController::class, 'lihatSnapshot'])->middleware('peran:kasir,admin,owner')->name('nota.snapshot');
    Route::patch('/transaksi/{transaksi}/status', [OperasionalTransaksiController::class, 'ubahStatus'])->middleware('peran:kasir,admin')->name('transaksi.status');
    Route::patch('/transaksi/{transaksi}/estimasi', [OperasionalTransaksiController::class, 'ubahEstimasi'])->middleware('peran:kasir,admin')->name('transaksi.estimasi');
    Route::middleware('peran:admin')->prefix('/admin/transaksi')->name('admin.transaksi.')->group(function (): void {
        Route::put('/{transaksi}/penugasan', [OperasionalTransaksiController::class, 'tetapkanKasir'])->name('penugasan.tetapkan');
        Route::delete('/{transaksi}/penugasan', [OperasionalTransaksiController::class, 'cabutKasir'])->name('penugasan.cabut');
    });
    Route::middleware('peran:kasir')->group(function (): void {
        Route::get('/transaksi/buat', [TransaksiController::class, 'buat'])->name('transaksi.buat');
        Route::post('/transaksi', [TransaksiController::class, 'simpan'])->name('transaksi.simpan');
        Route::get('/transaksi/{transaksi}/selesai', [OperasionalTransaksiController::class, 'selesai'])->name('transaksi.selesai');
    });
    Route::get('/transaksi/{transaksi}/pembayaran', [PembayaranController::class, 'formulir'])->middleware('peran:kasir')->name('pembayaran.form');
    Route::post('/transaksi/{transaksi}/pembayaran', [PembayaranController::class, 'simpan'])->middleware('peran:kasir')->name('pembayaran.simpan');
    Route::get('/pembayaran/{pembayaran}/berhasil', [PembayaranController::class, 'berhasil'])->middleware('peran:kasir')->name('pembayaran.berhasil');
    Route::middleware('peran:admin')->prefix('/admin/transaksi')->name('admin.pembayaran.')->group(function (): void {
        Route::get('/{transaksi}/rekonsiliasi', [PembayaranController::class, 'formulirRekonsiliasi'])->name('rekonsiliasi.form');
        Route::post('/{transaksi}/rekonsiliasi', [PembayaranController::class, 'rekonsiliasi'])->name('rekonsiliasi');
        Route::post('/{transaksi}/koreksi-pembayaran', [PembayaranController::class, 'koreksi'])->name('koreksi');
    });
    Route::middleware('peran:admin')->prefix('/admin/layanan')->name('layanan.admin.')->group(function (): void {
        Route::post('/', [LayananController::class, 'simpan'])->name('simpan');
        Route::put('/{layanan}', [LayananController::class, 'simpan'])->name('ubah');
        Route::patch('/{layanan}/status', [LayananController::class, 'ubahStatus'])->name('status');
        Route::delete('/{layanan}', [LayananController::class, 'hapus'])->name('hapus');
    });
    Route::prefix('/admin/pengguna')->name('admin.pengguna.')->middleware('peran:admin')->group(function (): void {
        Route::get('/', [AdminPenggunaController::class, 'indeks'])->name('index');
        Route::get('/{pengguna}/edit', [AdminPenggunaController::class, 'edit'])->name('edit');
        Route::get('/{pengguna}', [AdminPenggunaController::class, 'detail'])->name('show');
        Route::post('/', [AdminPenggunaController::class, 'simpan'])->name('simpan');
        Route::put('/{pengguna}', [AdminPenggunaController::class, 'simpan'])->name('ubah');
        Route::patch('/{pengguna}/status', [AdminPenggunaController::class, 'ubahStatus'])->name('status');
        Route::delete('/{pengguna}', [AdminPenggunaController::class, 'hapus'])->name('hapus');
        Route::post('/{pengguna}/kode-pemulihan', [AdminPenggunaController::class, 'terbitkanKode'])
            ->middleware('throttle:5,1')
            ->name('kode');
    });
    Route::prefix('/owner/pemulihan-kasir')->name('owner.pemulihan-kasir.')->middleware('peran:owner')->group(function (): void {
        Route::get('/', [AdminPenggunaController::class, 'indeksPemulihanKasir'])->name('index');
        Route::post('/{pengguna}/kode', [AdminPenggunaController::class, 'terbitkanKode'])
            ->middleware('throttle:5,1')
            ->name('kode');
    });
});
