<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PemulihanKataSandiController extends Controller
{
    private const MAKS_PERCOBAAN_KODE = 5;

    public function formulirKasir(): View
    {
        return view('auth.reset-kasir');
    }

    public function resetKasir(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:80'],
            'kode' => ['required', 'string', 'size:64'],
            'kata_sandi' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $this->pastikanPanjangKataSandi($data['kata_sandi']);

        $pengguna = Pengguna::query()
            ->where('nama_pengguna', $data['nama_pengguna'])
            ->where('peran_pengguna', Pengguna::PERAN_KASIR)
            ->where('status_akun_aktif', true)
            ->first();

        if (! $pengguna) {
            throw ValidationException::withMessages(['kode' => 'Nama pengguna atau kode pemulihan tidak valid.']);
        }

        $berhasil = DB::transaction(function () use ($pengguna, $data): bool {
            $akunTerkunci = Pengguna::query()
                ->whereKey($pengguna->getKey())
                ->where('peran_pengguna', Pengguna::PERAN_KASIR)
                ->where('status_akun_aktif', true)
                ->lockForUpdate()
                ->first();

            if (! $akunTerkunci) {
                return false;
            }

            $bantuan = DB::table('bantuan_penggantian_kata_sandi_kasir')
                ->where('nomor_pengguna_kasir', $akunTerkunci->getKey())
                ->whereNull('digunakan_pada')
                ->whereNull('dibatalkan_pada')
                ->where('berlaku_sampai', '>', now())
                ->orderByDesc('nomor_bantuan_penggantian_kata_sandi')
                ->lockForUpdate()
                ->first();

            if (! $bantuan) {
                return false;
            }

            $jumlahPercobaanGagal = (int) $bantuan->jumlah_percobaan_gagal;
            if ($jumlahPercobaanGagal >= self::MAKS_PERCOBAAN_KODE) {
                return false;
            }

            if (! Hash::check($data['kode'], $bantuan->nilai_hash_kode_penggantian)) {
                $jumlahPercobaanGagal++;
                $perubahan = ['jumlah_percobaan_gagal' => $jumlahPercobaanGagal];

                if ($jumlahPercobaanGagal >= self::MAKS_PERCOBAAN_KODE) {
                    $perubahan['dibatalkan_pada'] = now();
                }

                DB::table('bantuan_penggantian_kata_sandi_kasir')
                    ->where('nomor_bantuan_penggantian_kata_sandi', $bantuan->nomor_bantuan_penggantian_kata_sandi)
                    ->update($perubahan);

                return false;
            }

            $diklaim = DB::table('bantuan_penggantian_kata_sandi_kasir')
                ->where('nomor_bantuan_penggantian_kata_sandi', $bantuan->nomor_bantuan_penggantian_kata_sandi)
                ->whereNull('digunakan_pada')
                ->whereNull('dibatalkan_pada')
                ->where('berlaku_sampai', '>', now())
                ->where('jumlah_percobaan_gagal', '<', self::MAKS_PERCOBAAN_KODE)
                ->update(['digunakan_pada' => now()]);

            if ($diklaim !== 1) {
                return false;
            }

            $akunTerkunci->forceFill([
                'nilai_hash_kata_sandi' => Hash::make($data['kata_sandi']),
            ])->save();

            return true;
        });

        if (! $berhasil) {
            throw ValidationException::withMessages(['kode' => 'Nama pengguna atau kode pemulihan tidak valid.']);
        }

        return redirect()->route('masuk')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function pastikanPanjangKataSandi(string $kataSandi): void
    {
        if (strlen($kataSandi) > 72) {
            throw ValidationException::withMessages(['kata_sandi' => 'Kata sandi melebihi batas teknis sementara.']);
        }
    }
}
