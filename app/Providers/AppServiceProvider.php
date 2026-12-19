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
    $this->app->make('translator')->addLines(
        \Illuminate\Support\Arr::dot(['validation' => [
            'array' => ':attribute harus berupa daftar.',
            'boolean' => ':attribute harus bernilai benar atau salah.',
            'confirmed' => ':attribute dan konfirmasinya tidak sama.',
            'current_password' => 'Kata sandi lama tidak sesuai.',
            'email' => ':attribute harus berupa alamat surel yang valid.',
            'exists' => ':attribute yang dipilih tidak valid.',
            'in' => ':attribute yang dipilih tidak valid.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'max' =>    [
                'array' => ':attribute tidak boleh lebih dari :max item.',
                'numeric' => ':attribute tidak boleh lebih besar dari :max.',
                'string' => ':attribute tidak boleh lebih dari :max karakter.',
            ],
            'min' => [
                'array' => ':attribute minimal harus berisi :min item.',
                'numeric' => ':attribute minimal :min.',
                'string' => ':attribute minimal :min karakter.',
            ],
            'regex' => 'Format :attribute tidak valid.',
            'required' => ':attribute wajib diisi.',
            'size' => [
                'array' => ':attribute harus berisi :size item.',
                'numeric' => ':attribute harus bernilai :size.',
                'string' => ':attribute harus tepat :size karakter.',
            ],
            'string' => ':attribute harus berupa teks.',
            'unique' => ':attribute sudah digunakan.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'after_or_equal' => ':attribute harus berupa tanggal pada atau setelah :date.',

            'attributes' => [
                'pengenal' => 'Nama pengguna atau surel',
                'kata_sandi' => 'Kata sandi',
                'kata_sandi_baru' => 'Kata sandi baru',
                'kata_sandi_lama' => 'Kata sandi lama',
                'kata_sandi_confirmation' => 'Konfirmasi kata sandi',
                'nama_pengguna' => 'Nama pengguna',
                'nama_lengkap' => 'Nama lengkap',
                'alamat_surel' => 'Alamat surel',
                'kode' => 'Kode pemulihan',
                'nama_pelanggan' => 'Nama pelanggan',
                'nomor_telepon' => 'Nomor telepon',
                'alamat_lengkap' => 'Alamat lengkap',
                'rincian' => 'Rincian layanan',
                'rincian.*.nomor_layanan' => 'Layanan',
                'rincian.*.jumlah_layanan' => 'Jumlah layanan',
                'nama_layanan' => 'Nama layanan',
                'deskripsi_layanan' => 'Deskripsi layanan',
                'satuan_perhitungan' => 'Satuan perhitungan',
                'tarif_per_satuan_rupiah' => 'Tarif per satuan',
                'lama_pengerjaan_hari' => 'Lama pengerjaan',
                'alasan' => 'Alasan',
                'alasan_perubahan' => 'Alasan perubahan',
                'alasan_perubahan_penugasan' => 'Alasan perubahan penugasan',
                'alasan_pemeriksaan' => 'Alasan pemeriksaan',
                'hasil_pemeriksaan' => 'Hasil pemeriksaan',
                'status_laundry' => 'Status laundry',
                'tanggal_estimasi_selesai' => 'Tanggal estimasi selesai',
                'tanggal_mulai' => 'Tanggal mulai',
                'uang_diterima_rupiah' => 'Uang yang diterima',
                'jumlah_uang_diterima_rupiah' => 'Uang yang diterima',
                'nomor_pengguna_kasir' => 'Kasir',
                'nomor_pengguna_kasir_penerima_uang' => 'Kasir penerima uang',
            ],
        ]]), 
        'id'
     );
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
