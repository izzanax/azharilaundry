<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function formulir(Transaksi $transaksi): View
    {
        $this->pastikanKasirBerhak($transaksi, request()->user());
        abort_unless($transaksi->status_pembayaran === 'belum_dibayar', 409);

        return view('pembayaran.form', ['transaksi' => $transaksi, 'kunci' => (string) Str::uuid()]);
    }

    public function simpan(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $this->pastikanKasirBerhak($transaksi, $request->user());
        $data = $request->validate([
            'uang_diterima_rupiah' => ['required', 'integer', 'min:1', 'max:9223372036854775807'],
            'kunci_pencegah_pencatatan_pembayaran_ganda' => ['required', 'uuid'],
        ]);
        $kunci = $data['kunci_pencegah_pencatatan_pembayaran_ganda'];

        try {
            $pembayaran = DB::transaction(function () use ($transaksi, $request, $data, $kunci): Pembayaran {
                $terkunci = Transaksi::query()->whereKey($transaksi->getKey())->lockForUpdate()->firstOrFail();
                $ulang = Pembayaran::query()->where('kunci_pencegah_pencatatan_pembayaran_ganda', $kunci)->first();
                if ($ulang) {
                    abort_unless((int) $ulang->nomor_urutan_transaksi === (int) $terkunci->getKey(), 409);
                    abort_unless($ulang->status_catatan_pembayaran === 'sah', 409);
                    return $ulang;
                }
                if ($terkunci->status_pembayaran !== 'belum_dibayar') {
                    throw ValidationException::withMessages(['pembayaran' => 'Transaksi sudah Lunas.']);
                }
                $tagihan = (int) $terkunci->total_tagihan_rupiah;
                $diterima = (int) $data['uang_diterima_rupiah'];
                if ($diterima < $tagihan) {
                    throw ValidationException::withMessages(['uang_diterima_rupiah' => 'Uang yang diterima harus sama dengan atau melebihi tagihan.']);
                }

                $pembayaranData = [
                    'nomor_urutan_transaksi' => $terkunci->getKey(),
                    'jumlah_tagihan_dibayar_rupiah' => $tagihan,
                    'uang_diterima_rupiah' => $diterima,
                    'metode_pembayaran' => 'tunai',
                    'nomor_pengguna_penerima_uang' => $request->user()->getKey(),
                    'nomor_pengguna_pencatat_pembayaran' => $request->user()->getKey(),
                    'waktu_penerimaan_uang' => now('UTC'),
                    'status_catatan_pembayaran' => 'sah',
                    'kunci_pencegah_pencatatan_pembayaran_ganda' => $kunci,
                ];
                if (DB::connection()->getDriverName() === 'sqlite') {
                    $pembayaranData['uang_kembalian_rupiah'] = $diterima - $tagihan;
                }
                $pembayaran = Pembayaran::query()->create($pembayaranData);
                $terkunci->status_pembayaran = 'lunas';
                $terkunci->save();

                return $pembayaran;
            }, 3);
        } catch (QueryException $exception) {
            if ($this->duplikatKunci($exception)) {
                $pembayaran = $this->cariPembayaranTervalidasi($kunci, $transaksi->getKey());
                if ($pembayaran) {
                    return redirect()->route('pembayaran.berhasil', $pembayaran->getKey());
                }

                return $this->tanganiHasilBelumPasti($request, $kunci, $transaksi->getKey());
            }

            if (! $this->merupakanGangguanKoneksi($exception)) {
                throw $exception;
            }

            return $this->tanganiHasilBelumPasti($request, $kunci, $transaksi->getKey());
        }

        return redirect()->route('pembayaran.berhasil', $pembayaran->getKey());
    }

    public function berhasil(Pembayaran $pembayaran): View
    {
        abort_unless($pembayaran->nomor_pengguna_pencatat_pembayaran === auth()->id(), 403);

        return view('pembayaran.berhasil', ['pembayaran' => $pembayaran, 'transaksi' => Transaksi::query()->findOrFail($pembayaran->nomor_urutan_transaksi)]);
    }

    public function rekonsiliasi(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validate([
            'nomor_pengguna_kasir_penerima_uang' => ['required', 'integer', 'exists:pengguna,nomor_pengguna'],
            'jumlah_uang_diterima_rupiah' => ['required', 'integer', 'min:1'],
            'kunci_pencegah_pencatatan_pembayaran_ganda' => ['required', 'uuid'],
            'alasan_pemeriksaan' => ['required', 'string'],
            'hasil_pemeriksaan' => ['required', 'string'],
        ]);
        $kasirPenerima = Pengguna::query()
            ->whereKey((int) $data['nomor_pengguna_kasir_penerima_uang'])
            ->where('peran_pengguna', Pengguna::PERAN_KASIR)
            ->where('status_akun_aktif', true)
            ->first();
        if (! $kasirPenerima) {
            throw ValidationException::withMessages([
                'nomor_pengguna_kasir_penerima_uang' => 'Penerima uang harus akun Kasir yang aktif.',
            ]);
        }
        $pembayaran = DB::transaction(function () use ($request, $transaksi, $data): ?Pembayaran {
            $terkunci = Transaksi::query()->whereKey($transaksi->getKey())->lockForUpdate()->firstOrFail();
            $sudahAda = Pembayaran::query()->where('kunci_pencegah_pencatatan_pembayaran_ganda', $data['kunci_pencegah_pencatatan_pembayaran_ganda'])->first();
            if ($sudahAda) {
                abort_unless((int) $sudahAda->nomor_urutan_transaksi === (int) $terkunci->getKey(), 409);
                abort_unless($sudahAda->status_catatan_pembayaran === 'sah' && $terkunci->status_pembayaran === 'lunas', 409);
                $catatanAda = DB::table('catatan_aktivitas_pengguna')
                    ->where('nama_tindakan', 'pembayaran_direkonsiliasi')
                    ->where('referensi_catatan_insiden', $data['kunci_pencegah_pencatatan_pembayaran_ganda'])->exists();
                if (! $catatanAda) {
                    DB::table('catatan_aktivitas_pengguna')->insert([
                        'nomor_pengguna_pelaku' => $request->user()->getKey(),
                        'nama_tindakan' => 'pembayaran_direkonsiliasi',
                        'jenis_data_sasaran' => 'pembayaran',
                        'nomor_data_sasaran' => $sudahAda->getKey(),
                        'nomor_pembayaran_terkait' => $sudahAda->getKey(),
                        'nomor_pengguna_kasir_penerima_uang' => $sudahAda->nomor_pengguna_penerima_uang,
                        'jumlah_uang_diterima_rupiah' => $sudahAda->uang_diterima_rupiah,
                        'waktu_penerimaan_sebenarnya' => $sudahAda->waktu_penerimaan_uang,
                        'referensi_catatan_insiden' => $data['kunci_pencegah_pencatatan_pembayaran_ganda'],
                        'alasan_tindakan' => $data['alasan_pemeriksaan'],
                        'hasil_pemeriksaan' => $data['hasil_pemeriksaan'],
                        'waktu_aktivitas' => now('UTC'),
                    ]);
                }

                return $sudahAda;
            }
            abort_unless($terkunci->status_pembayaran === 'belum_dibayar', 409);
            $jumlah = (int) $data['jumlah_uang_diterima_rupiah'];
            abort_if($jumlah < (int) $terkunci->total_tagihan_rupiah, 422, 'Nominal rekonsiliasi kurang dari tagihan.');

            $pembayaranData = [
                'nomor_urutan_transaksi' => $terkunci->getKey(),
                'jumlah_tagihan_dibayar_rupiah' => $terkunci->total_tagihan_rupiah,
                'uang_diterima_rupiah' => $jumlah,
                'metode_pembayaran' => 'tunai',
                'nomor_pengguna_penerima_uang' => $data['nomor_pengguna_kasir_penerima_uang'],
                'nomor_pengguna_pencatat_pembayaran' => $request->user()->getKey(),
                'waktu_penerimaan_uang' => now('UTC'),
                'status_catatan_pembayaran' => 'sah',
                'kunci_pencegah_pencatatan_pembayaran_ganda' => $data['kunci_pencegah_pencatatan_pembayaran_ganda'],
            ];
            if (DB::connection()->getDriverName() === 'sqlite') {
                $pembayaranData['uang_kembalian_rupiah'] = $jumlah - (int) $terkunci->total_tagihan_rupiah;
            }
            $pembayaran = Pembayaran::query()->create($pembayaranData);
            $terkunci->status_pembayaran = 'lunas';
            $terkunci->save();

            DB::table('catatan_aktivitas_pengguna')->insert([
                'nomor_pengguna_pelaku' => $request->user()->getKey(),
                'nama_tindakan' => 'pembayaran_direkonsiliasi',
                'jenis_data_sasaran' => 'pembayaran',
                'nomor_data_sasaran' => $pembayaran->getKey(),
                'nomor_urutan_transaksi_terkait' => $terkunci->getKey(),
                'nomor_pembayaran_terkait' => $pembayaran->getKey(),
                'nomor_pengguna_kasir_penerima_uang' => $data['nomor_pengguna_kasir_penerima_uang'],
                'jumlah_uang_diterima_rupiah' => $jumlah,
                'waktu_penerimaan_sebenarnya' => now('UTC'),
                'referensi_catatan_insiden' => $data['kunci_pencegah_pencatatan_pembayaran_ganda'],
                'alasan_tindakan' => $data['alasan_pemeriksaan'],
                'hasil_pemeriksaan' => $data['hasil_pemeriksaan'],
                'waktu_aktivitas' => now('UTC'),
            ]);

            return $pembayaran;
        });

        return back()->with('status', $pembayaran
            ? 'Rekonsiliasi berhasil dikaitkan dengan catatan pembayaran yang tersimpan.'
            : 'Catatan rekonsiliasi tersimpan.');
    }

    public function formulirRekonsiliasi(Transaksi $transaksi): View
    {
        return view('pembayaran.rekonsiliasi', [
            'transaksi' => $transaksi,
            'kasir' => Pengguna::query()->where('peran_pengguna', Pengguna::PERAN_KASIR)->where('status_akun_aktif', true)->orderBy('nama_lengkap')->get(),
        ]);
    }

    public function koreksi(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validate(['alasan_koreksi' => ['required', 'string', 'max:5000']]);
        DB::transaction(function () use ($transaksi, $request, $data): void {
            $terkunci = Transaksi::query()->whereKey($transaksi->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($terkunci->status_pembayaran === 'lunas', 409);
            $pembayaran = Pembayaran::query()->where('nomor_urutan_transaksi', $terkunci->getKey())
                ->where('status_catatan_pembayaran', 'sah')->lockForUpdate()->firstOrFail();
            $pembayaran->status_catatan_pembayaran = 'dikoreksi';
            $pembayaran->save();
            DB::table('catatan_aktivitas_pengguna')->insert([
                'nomor_pengguna_pelaku' => $request->user()->getKey(),
                'nama_tindakan' => 'pembayaran_dikoreksi',
                'jenis_data_sasaran' => 'pembayaran',
                'nomor_data_sasaran' => $pembayaran->getKey(),
                'nomor_urutan_transaksi_terkait' => $terkunci->getKey(),
                'nomor_pembayaran_terkait' => $pembayaran->getKey(),
                'status_pembayaran_sebelumnya' => 'lunas',
                'status_pembayaran_sesudahnya' => 'belum_dibayar',
                'jumlah_rupiah_sebelumnya' => $pembayaran->jumlah_tagihan_dibayar_rupiah,
                'jumlah_rupiah_sesudahnya' => 0,
                'alasan_tindakan' => $data['alasan_koreksi'],
                'kode_pengecualian_koreksi' => 'G1-D3',
                'waktu_aktivitas' => now('UTC'),
            ]);
            $terkunci->status_pembayaran = 'belum_dibayar';
            $terkunci->save();
        });

        return back()->with('status', 'Koreksi pencatatan pembayaran tersimpan. Status laundry tidak berubah.');
    }

    private function pastikanKasirBerhak(Transaksi $transaksi, Pengguna $pengguna): void
    {
        abort_unless($pengguna->peran_pengguna === Pengguna::PERAN_KASIR, 403);
        $pembuat = (int) $transaksi->nomor_pengguna_pembuat === (int) $pengguna->getKey();
        $ditugaskan = DB::table('penugasan_transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())
            ->where('nomor_pengguna_kasir', $pengguna->getKey())->where('status_penugasan', 'aktif')->exists();
        abort_unless($pembuat || $ditugaskan, 403);
    }

    private function duplikatKunci(QueryException $exception): bool
    {
        if (($exception->errorInfo[0] ?? null) !== '23000') {
            return false;
        }
        $pesan = (string) ($exception->errorInfo[2] ?? '');
        if ($exception->connectionName === 'mysql') {
            return (int) ($exception->errorInfo[1] ?? 0) === 1062
                && str_contains($pesan, 'Duplicate entry')
                && preg_match("/for key ['`](?:[^'`]*\\.)?uq_pembayaran_kunci_idempotensi['`]/i", $pesan) === 1;
        }

        return $exception->connectionName === 'sqlite'
            && (int) ($exception->errorInfo[1] ?? 0) === 19
            && trim($pesan) === 'UNIQUE constraint failed: pembayaran.kunci_pencegah_pencatatan_pembayaran_ganda';
    }

    private function cariPembayaranTervalidasi(string $kunci, int $nomorTransaksi): ?Pembayaran
    {
        try {
            $pembayaran = Pembayaran::query()->where('kunci_pencegah_pencatatan_pembayaran_ganda', $kunci)->first();
            if (! $pembayaran || (int) $pembayaran->nomor_urutan_transaksi !== $nomorTransaksi
                || $pembayaran->status_catatan_pembayaran !== 'sah') {
                return null;
            }

            $transaksi = Transaksi::query()->find($nomorTransaksi);

            return $transaksi && $transaksi->status_pembayaran === 'lunas' ? $pembayaran : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function merupakanGangguanKoneksi(QueryException $exception): bool
    {
        $kode = (int) ($exception->errorInfo[1] ?? 0);
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $pesan = strtolower((string) ($exception->errorInfo[2] ?? $exception->getMessage()));

        return str_starts_with($sqlState, '08')
            || in_array($kode, [2002, 2003, 2006, 2013, 2055], true)
            || str_contains($pesan, 'connection timed out')
            || str_contains($pesan, 'server has gone away')
            || str_contains($pesan, 'lost connection');
    }

    private function tanganiHasilBelumPasti(Request $request, string $kunci, int $nomorTransaksi): RedirectResponse
    {
        $pembayaran = $this->cariPembayaranTervalidasi($kunci, $nomorTransaksi);
        if ($pembayaran) {
            return redirect()->route('pembayaran.berhasil', $pembayaran->getKey());
        }

        return back()->withInput($request->all())->with('hasil_pembayaran_belum_pasti', true);
    }
}
