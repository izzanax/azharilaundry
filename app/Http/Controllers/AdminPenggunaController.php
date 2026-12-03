<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminPenggunaController extends Controller
{
    private const REFERENSI_PENGGUNA = [
        'bantuan_penggantian_kata_sandi_kasir' => ['nomor_pengguna_kasir', 'nomor_pengguna_admin_penerbit'],
        'catatan_aktivitas_pengguna' => ['nomor_pengguna_pelaku'],
        'catatan_operasional' => ['nomor_pengguna_pencatat'],
        'catatan_rekonsiliasi_pembayaran' => ['nomor_pengguna_admin_pemeriksa', 'nomor_pengguna_kasir_penerima_uang'],
        'pelanggan' => ['nomor_pengguna_pembuat'],
        'pembayaran' => ['nomor_pengguna_pencatat_pembayaran', 'nomor_pengguna_penerima_uang'],
        'penerbitan_nota' => ['nomor_pengguna_peminta'],
        'riwayat_koreksi_pembayaran' => ['nomor_pengguna_pengoreksi'],
        'riwayat_penugasan_transaksi' => ['nomor_pengguna_admin_pemberi_penugasan', 'nomor_pengguna_admin_pencabut_penugasan', 'nomor_pengguna_kasir_yang_ditugaskan'],
        'riwayat_perubahan_data_pelanggan' => ['nomor_pengguna_pengubah'],
        'riwayat_perubahan_estimasi' => ['nomor_pengguna_pengubah'],
        'riwayat_perubahan_status_laundry' => ['nomor_pengguna_pengubah'],
        'transaksi' => ['nomor_pengguna_kasir_penanggung_jawab', 'nomor_pengguna_pembuat', 'nomor_pengguna_pencatat'],
    ];

    public function indeks(): View
    {
        $pengguna = Pengguna::query()->where('peran_pengguna', Pengguna::PERAN_KASIR)->orderBy('nama_lengkap')->paginate(20);

        return view('admin.pengguna.index', [
            'pengguna' => $pengguna,
            'akunDenganRiwayat' => $this->akunDenganRiwayat($pengguna->getCollection()),
        ]);
    }

    public function edit(Pengguna $pengguna): View
    {
        $this->pastikanKasir($pengguna);

        return view('admin.pengguna.edit', ['akun' => $pengguna]);
    }

    public function detail(Pengguna $pengguna): View
    {
        $this->pastikanKasir($pengguna);

        return view('admin.pengguna.show', ['akun' => $pengguna]);
    }

    public function simpan(Request $request, ?Pengguna $pengguna = null): RedirectResponse
    {
        if ($pengguna) {
            $this->pastikanKasir($pengguna);
        }

        $rules = [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nama_pengguna' => ['required', 'string', 'max:80', Rule::unique('pengguna', 'nama_pengguna')->ignore($pengguna?->getKey(), 'nomor_pengguna')],
            'alamat_surel' => ['nullable', 'email', 'max:100', Rule::unique('pengguna', 'alamat_surel')->ignore($pengguna?->getKey(), 'nomor_pengguna')],
            'peran_pengguna' => [$pengguna ? 'sometimes' : 'required', Rule::in([Pengguna::PERAN_KASIR])],
        ];
        if (! $pengguna) {
            $rules['password'] = ['required', 'string', 'min:12', 'confirmed'];
        }
        $data = $request->validate($rules);
        $data['alamat_surel'] = blank($data['alamat_surel'] ?? null) ? null : $data['alamat_surel'];

        $benturanSurelNama = Pengguna::query()->where('alamat_surel', $data['nama_pengguna'])
            ->when($pengguna, fn ($query) => $query->where('nomor_pengguna', '<>', $pengguna->getKey()))->exists();
        $benturanNamaSurel = $data['alamat_surel'] !== null && Pengguna::query()->where('nama_pengguna', $data['alamat_surel'])
            ->when($pengguna, fn ($query) => $query->where('nomor_pengguna', '<>', $pengguna->getKey()))->exists();
        if ($benturanSurelNama || $benturanNamaSurel) {
            return back()->withErrors(['nama_pengguna' => 'Nama pengguna dan alamat surel tidak boleh bertabrakan.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        if ($pengguna) {
            unset($data['kata_sandi']);
            $pengguna->update($data);

            return redirect()->route('admin.pengguna.index')->with('status', 'Data akun Kasir berhasil diperbarui.');
        }

        if (strlen($data['password']) > 72) {
            return back()->withErrors(['password' => 'Kata sandi melebihi batas teknis sementara 72 byte untuk Bcrypt.'])->withInput($request->except('password', 'password_confirmation'));
        }

        $akun = DB::transaction(fn (): Pengguna => Pengguna::query()->create([
            'nama_lengkap' => $data['nama_lengkap'],
            'nama_pengguna' => $data['nama_pengguna'],
            'alamat_surel' => $data['alamat_surel'],
            'nilai_hash_kata_sandi' => Hash::make($data['password']),
            'peran_pengguna' => Pengguna::PERAN_KASIR,
            'status_akun_aktif' => true,
        ]));

        return redirect()->route('admin.pengguna.index')->with('status', 'Akun Kasir berhasil dibuat.')
            ->with('akun_dibuat', ['nama_lengkap' => $akun->nama_lengkap, 'nama_pengguna' => $akun->nama_pengguna]);
    }

    public function ubahStatus(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $this->pastikanKasir($pengguna);
        $data = $request->validate(['status_akun_aktif' => ['required', 'boolean']]);
        $pengguna->forceFill(['status_akun_aktif' => (bool) $data['status_akun_aktif']])->save();

        return back()->with('status', $pengguna->status_akun_aktif ? 'Akun Kasir telah diaktifkan.' : 'Akun Kasir telah dinonaktifkan.');
    }

    public function hapus(Pengguna $pengguna): RedirectResponse
    {
        $bolehDihapus = DB::transaction(function () use ($pengguna): bool {
            $terkunci = Pengguna::query()->whereKey($pengguna->getKey())->lockForUpdate()->firstOrFail();
            $this->pastikanKasir($terkunci);
            if (in_array((int) $terkunci->getKey(), $this->akunDenganRiwayat(new Collection([$terkunci])), true)) {
                return false;
            }

            $terkunci->delete();

            return true;
        });

        if (! $bolehDihapus) {
            return back()->withErrors(['akun' => 'Akun memiliki riwayat atau keterkaitan operasional sehingga tidak dapat dihapus. Nonaktifkan akun jika sudah tidak digunakan.']);
        }

        return redirect()->route('admin.pengguna.index')->with('status', 'Akun Kasir berhasil dihapus.');
    }

    public function terbitkanKode(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $this->pastikanKasir($pengguna);
        abort_unless($pengguna->status_akun_aktif, 404);
        $data = $request->validate(['alasan' => ['required', 'string', 'max:2000']]);
        $alasan = trim($data['alasan']);
        if ($alasan === '') {
            return back()->withErrors(['alasan' => 'Alasan penerbitan wajib diisi.']);
        }

        $kode = bin2hex(random_bytes(32));
        DB::transaction(function () use ($pengguna, $request, $kode, $alasan): void {
            // Kunci akun agar dua penerbitan serentak tidak meninggalkan dua kode aktif.
            $akunTerkunci = Pengguna::query()
                ->whereKey($pengguna->getKey())
                ->where('peran_pengguna', Pengguna::PERAN_KASIR)
                ->where('status_akun_aktif', true)
                ->lockForUpdate()
                ->firstOrFail();

            $waktuSekarang = now();

            DB::table('bantuan_penggantian_kata_sandi_kasir')
                ->where('nomor_pengguna_kasir', $akunTerkunci->getKey())
                ->whereNull('digunakan_pada')->whereNull('dibatalkan_pada')
                ->update(['dibatalkan_pada' => $waktuSekarang]);

            DB::table('bantuan_penggantian_kata_sandi_kasir')->insert([
                'nomor_pengguna_kasir' => $akunTerkunci->getKey(),
                'nomor_pengguna_admin_penerbit' => $request->user()->getKey(),
                'nilai_hash_kode_penggantian' => Hash::make($kode),
                'berlaku_sampai' => $waktuSekarang->copy()->addMinutes(15),
                'jumlah_percobaan_gagal' => 0,
                'dibuat_pada' => $waktuSekarang,
            ]);

            // Audit tersimpan dalam transaksi yang sama. Kode dan hash tidak pernah dicatat.
            DB::table('catatan_aktivitas_pengguna')->insert([
                'nomor_pengguna_pelaku' => $request->user()->getKey(),
                'nama_tindakan' => 'terbitkan_kode_pemulihan_kasir',
                'jenis_data_sasaran' => 'pengguna',
                'nomor_data_sasaran' => $akunTerkunci->getKey(),
                'data_sebelumnya' => null,
                'data_sesudahnya' => json_encode([
                    'status' => 'kode_diterbitkan',
                    'masa_berlaku_menit' => 15,
                    'maks_percobaan_gagal' => 5,
                ], JSON_THROW_ON_ERROR),
                'alasan_tindakan' => $alasan,
                'nomor_permintaan' => null,
                'waktu_aktivitas' => $waktuSekarang,
            ]);
        });

        return back()->with('kode_pemulihan_sekali', $kode);
    }

    /** @return list<int> */
    private function akunDenganRiwayat(Collection $akun): array
    {
        $ids = $akun->modelKeys();
        $terkait = [];

        if ($ids === []) {
            return $terkait;
        }

        foreach (self::REFERENSI_PENGGUNA as $tabel => $kolomKolom) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }
            foreach ($kolomKolom as $kolom) {
                $terkait = array_merge($terkait, DB::table($tabel)->whereIn($kolom, $ids)->distinct()->pluck($kolom)->map(fn ($id): int => (int) $id)->all());
            }
        }

        return array_values(array_unique($terkait));
    }

    private function pastikanKasir(Pengguna $pengguna): void
    {
        abort_unless($pengguna->peran_pengguna === Pengguna::PERAN_KASIR, 404);
    }
}
