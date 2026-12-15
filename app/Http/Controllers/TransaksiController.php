<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\PenghitungNomorTransaksi;
use App\Models\RincianTransaksi;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function buat(): View
    {
        return view('transaksi.buat', [
            'layanan' => Layanan::query()->where('status_layanan_aktif', true)->orderBy('nama_layanan')->get(),
            'kunciIdempotensi' => (string) Str::uuid(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kunci_pencegah_pengiriman_transaksi_ganda' => ['required', 'uuid'],
            'nama_pelanggan' => ['required', 'string', 'max:150'],
            'nomor_telepon' => ['required', 'string', 'max:30', 'regex:/\A[0-9]+\z/'],
            'alamat_lengkap' => ['required', 'string'],
            'rincian' => ['required', 'array', 'min:1'],
            'rincian.*.nomor_layanan' => ['required', 'integer', 'min:1'],
            'rincian.*.jumlah_layanan' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ], [
            'nomor_telepon.regex' => 'Nomor telepon hanya boleh berisi angka 0–9.',
        ]);

        $pengguna = $request->user();
        $kunci = $data['kunci_pencegah_pengiriman_transaksi_ganda'];
        $sudahAda = Transaksi::query()->where('kunci_pencegah_pengiriman_transaksi_ganda', $kunci)->first();
        if ($sudahAda) {
            return redirect()->route('transaksi.selesai', $sudahAda->getKey());
        }

        $tanggal = Carbon::now('Asia/Jakarta')->toDateString();
        try {
            $transaksi = DB::transaction(function () use ($data, $pengguna, $kunci, $tanggal): Transaksi {
                $nomorLayanan = collect($data['rincian'])->pluck('nomor_layanan')->unique()->values();
                $layanan = Layanan::query()->whereIn('nomor_layanan', $nomorLayanan)
                    ->where('status_layanan_aktif', true)->lockForUpdate()->get()->keyBy('nomor_layanan');
                if ($layanan->count() !== $nomorLayanan->count()) {
                    throw ValidationException::withMessages(['rincian' => 'Salah satu layanan sudah tidak tersedia.']);
                }

                $baris = [];
                $total = 0;
                $durasiTerpanjang = 0;
                foreach ($data['rincian'] as $rincian) {
                    $item = $layanan->get((int) $rincian['nomor_layanan']);
                    $jumlah = (int) $rincian['jumlah_layanan'];
                    $tarif = (int) $item->tarif_per_satuan_rupiah;
                    if ($tarif > intdiv(PHP_INT_MAX, $jumlah)) {
                        throw ValidationException::withMessages(['rincian' => 'Subtotal melebihi batas perhitungan Rupiah.']);
                    }
                    $subtotal = $tarif * $jumlah;
                    if ($total > PHP_INT_MAX - $subtotal) {
                        throw ValidationException::withMessages(['rincian' => 'Total melebihi batas perhitungan Rupiah.']);
                    }
                    $total += $subtotal;
                    $durasiTerpanjang = max($durasiTerpanjang, (int) $item->lama_pengerjaan_hari);
                    $baris[] = [
                        'nomor_layanan' => $item->getKey(),
                        'nama_layanan_saat_transaksi' => $item->nama_layanan,
                        'satuan_saat_transaksi' => $item->satuan_perhitungan,
                        'jumlah_layanan' => $jumlah,
                        'tarif_satuan_saat_transaksi_rupiah' => $tarif,
                        'lama_pengerjaan_saat_transaksi_hari' => $item->lama_pengerjaan_hari,
                        'subtotal_rupiah' => $subtotal,
                    ];
                }

                DB::table('penghitung_nomor_transaksi')->insertOrIgnore([
                    'tanggal_operasional' => $tanggal,
                    'nomor_terakhir_digunakan' => 0,
                    'diperbarui_pada' => now('UTC'),
                ]);
                $penghitung = PenghitungNomorTransaksi::query()->whereDate('tanggal_operasional', $tanggal)->lockForUpdate()->firstOrFail();
                $urutan = (int) $penghitung->nomor_terakhir_digunakan + 1;
                if ($urutan > 9999) {
                    throw ValidationException::withMessages(['transaksi' => 'Nomor transaksi harian telah mencapai batas.']);
                }
                $penghitung->nomor_terakhir_digunakan = $urutan;
                $penghitung->diperbarui_pada = now('UTC');
                $penghitung->save();

                $kodeTransaksi = 'AZH-'.str_replace('-', '', $tanggal).'-'.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
                $waktu = now('UTC');
                $transaksi = new Transaksi([
                    'kode_transaksi' => $kodeTransaksi,
                    'nomor_pelanggan_asal' => null,
                    'kode_pelanggan' => Str::lower(Str::random(32)),
                    'nama_pelanggan' => $data['nama_pelanggan'],
                    'nomor_telepon_pelanggan' => $data['nomor_telepon'],
                    'alamat_pelanggan' => $data['alamat_lengkap'],
                    'nomor_pengguna_pembuat_pelanggan' => $pengguna->getKey(),
                    'pelanggan_dibuat_pada' => $waktu,
                    'pelanggan_diperbarui_pada' => $waktu,
                    'nomor_pengguna_pembuat' => $pengguna->getKey(),
                    'waktu_transaksi' => $waktu,
                    'tanggal_estimasi_selesai' => Carbon::parse($tanggal, 'Asia/Jakarta')->addDays($durasiTerpanjang)->toDateString(),
                    'status_laundry' => 'diproses',
                    'status_pembayaran' => 'belum_dibayar',
                    'total_tagihan_rupiah' => $total,
                    'kunci_pencegah_pengiriman_transaksi_ganda' => $kunci,
                    'nama_pelanggan_saat_transaksi' => $data['nama_pelanggan'],
                    'nomor_telepon_pelanggan_saat_transaksi' => $data['nomor_telepon'],
                    'alamat_pelanggan_saat_transaksi' => $data['alamat_lengkap'],
                ]);
                $transaksi->nomor_pengguna_kasir_penanggung_jawab = $pengguna->getKey();
                $transaksi->save();

                foreach ($baris as $barisRincian) {
                    RincianTransaksi::query()->create(['nomor_urutan_transaksi' => $transaksi->getKey()] + $barisRincian);
                }

                DB::table('penugasan_transaksi')->insert([
                    'nomor_urutan_transaksi' => $transaksi->getKey(),
                    'nomor_pengguna_kasir' => $pengguna->getKey(),
                    'sumber_penugasan' => 'otomatis_saat_dibuat',
                    'nomor_pengguna_admin_pemberi' => null,
                    'waktu_penugasan' => $waktu,
                    'status_penugasan' => 'aktif',
                    'dibuat_pada' => $waktu,
                ]);

                return $transaksi;
            }, 3);
        } catch (QueryException $exception) {
            if ($this->merupakanKonflikIdempotensi($exception)) {
                $sudahAda = Transaksi::query()->where('kunci_pencegah_pengiriman_transaksi_ganda', $kunci)->first();
                if ($sudahAda) {
                    return redirect()->route('transaksi.selesai', $sudahAda->getKey());
                }
            }
            throw $exception;
        }

        return redirect()->route('transaksi.selesai', $transaksi->getKey());
    }

    private function merupakanKonflikIdempotensi(QueryException $exception): bool
    {
        if (($exception->errorInfo[0] ?? null) !== '23000') {
            return false;
        }

        $pesan = (string) ($exception->errorInfo[2] ?? '');

        if ($exception->connectionName === 'mysql') {
            return (int) ($exception->errorInfo[1] ?? 0) === 1062
                && str_contains($pesan, 'Duplicate entry')
                && preg_match("/for key ['`](?:[^'`]*\\.)?uq_transaksi_idempotensi['`]/i", $pesan) === 1;
        }

        if ($exception->connectionName === 'sqlite') {
            return (int) ($exception->errorInfo[1] ?? 0) === 19
                && trim($pesan) === 'UNIQUE constraint failed: transaksi.kunci_pencegah_pengiriman_transaksi_ganda';
        }

        return false;
    }

    public function selesai(Transaksi $transaksi): View
    {
        abort_unless($transaksi->nomor_pengguna_pembuat === auth()->id(), 403);

        return view('transaksi.selesai', ['transaksi' => $transaksi, 'rincian' => RincianTransaksi::query()->where('nomor_urutan_transaksi', $transaksi->getKey())->get()]);
    }
}
