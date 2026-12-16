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
    private const BATAS_PERCOBAAN_KODE = 5;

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

        $berhasil = DB::transaction(function () use ($data): bool {
            $pengguna = Pengguna::query()
                ->where('nama_pengguna', $data['nama_pengguna'])
                ->lockForUpdate()
                ->first();

            if (! $pengguna
                || $pengguna->peran_pengguna !== Pengguna::PERAN_KASIR
                || ! $pengguna->status_akun_aktif) {
                return false;
            }

            $bantuan = DB::table('bantuan_penggantian_kata_sandi_kasir')
                ->where('nomor_pengguna_kasir', $pengguna->getKey())
                ->whereNull('digunakan_pada')->whereNull('dibatalkan_pada')
                ->where('berlaku_sampai', '>', now('UTC'))
                ->orderByDesc('nomor_bantuan_penggantian_kata_sandi')
                ->lockForUpdate()->first();

            if (! $bantuan) {
                return false;
            }

            if ((int) $bantuan->jumlah_percobaan_gagal >= self::BATAS_PERCOBAAN_KODE) {
                return false;
            }

            if (! Hash::check($data['kode'], $bantuan->nilai_hash_kode_penggantian)) {
                $jumlahPercobaanGagal = (int) $bantuan->jumlah_percobaan_gagal + 1;
                $pembaruan = [
                    'jumlah_percobaan_gagal' => $jumlahPercobaanGagal,
                    'diperbarui_pada' => now('UTC'),
                ];
                if ($jumlahPercobaanGagal >= self::BATAS_PERCOBAAN_KODE) {
                    $pembaruan['dibatalkan_pada'] = now('UTC');
                }

                DB::table('bantuan_penggantian_kata_sandi_kasir')
                    ->where('nomor_bantuan_penggantian_kata_sandi', $bantuan->nomor_bantuan_penggantian_kata_sandi)
                    ->whereNull('digunakan_pada')->whereNull('dibatalkan_pada')
                    ->update($pembaruan);

                return false;
            }

            $diklaim = DB::table('bantuan_penggantian_kata_sandi_kasir')
                ->where('nomor_bantuan_penggantian_kata_sandi', $bantuan->nomor_bantuan_penggantian_kata_sandi)
                ->whereNull('digunakan_pada')->whereNull('dibatalkan_pada')
                ->where('berlaku_sampai', '>', now('UTC'))
                ->where('jumlah_percobaan_gagal', '<', self::BATAS_PERCOBAAN_KODE)
                ->update(['digunakan_pada' => now('UTC')]);
            if ($diklaim !== 1) {
                return false;
            }

            $atribut = ['nilai_hash_kata_sandi' => Hash::make($data['kata_sandi'])];
            $pengguna->forceFill($atribut)->save();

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
