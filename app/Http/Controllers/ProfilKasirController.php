<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfilKasirController extends Controller
{
    public function profil(Request $request): View
    {
        return view('kasir.profil', ['pengguna' => $request->user()]);
    }

    public function ubahSurel(Request $request): RedirectResponse
    {
        $pengguna = $request->user();
        $data = $request->validate([
            'alamat_surel' => ['nullable', 'email', 'max:100', Rule::unique('pengguna', 'alamat_surel')->ignore($pengguna->getKey(), 'nomor_pengguna')],
        ]);
        $alamatSurel = blank($data['alamat_surel'] ?? null) ? null : $data['alamat_surel'];

        if ($alamatSurel !== null && Pengguna::query()->where('nama_pengguna', $alamatSurel)->where('nomor_pengguna', '<>', $pengguna->getKey())->exists()) {
            throw ValidationException::withMessages(['alamat_surel' => 'Alamat surel tidak boleh sama dengan nama pengguna akun lain.']);
        }

        $pengguna->forceFill([
            'alamat_surel' => $alamatSurel,
        ])->save();

        return back()->with('status', 'Alamat surel berhasil diperbarui.');
    }

    public function ubahKataSandi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kata_sandi_lama' => ['required', 'current_password'],
            'kata_sandi_baru' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $this->pastikanBatasByte($data['kata_sandi_baru'], 'kata_sandi_baru');

        $request->user()->forceFill([
            'nilai_hash_kata_sandi' => Hash::make($data['kata_sandi_baru']),
            'token_pengingat_sesi' => null,
        ])->save();

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function pastikanBatasByte(string $kataSandi, string $kolom = 'kata_sandi'): void
    {
        if (strlen($kataSandi) > 72) {
            throw ValidationException::withMessages([$kolom => 'Kata sandi melebihi batas teknis sementara 72 byte untuk Bcrypt.']);
        }
    }
}
