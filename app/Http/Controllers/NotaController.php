<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\PenerbitanNota;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NotaController extends Controller
{
    public function pratinjau(Request $request, string $kode): View
    {
        $transaksi = $this->temukanTransaksi($kode);
        $this->pastikanDapatMelihatSnapshot($transaksi, $request->user());
        $jenis = $this->jenisSesuaiPembayaran($transaksi->status_pembayaran);
        if ($jenis === 'belum_dibayar') {
            $this->pastikanNotaBelumDibayarSudahPernahDiterbitkan($transaksi);
        }
        $terbitanPertama = $this->queryTerbitan($transaksi, $jenis)->where('nomor_terbitan', 1)->first();
        $terbitanTerakhir = $this->queryTerbitan($transaksi, $jenis)->orderByDesc('nomor_terbitan')->first();
        if ($terbitanTerakhir && ! $terbitanPertama) {
            abort(409, 'Riwayat penerbitan tidak memiliki snapshot asli yang dapat digunakan.');
        }

        return view('nota.cetak', [
            'dataNota' => $terbitanPertama?->data_nota_pada_saat_penerbitan ?? $this->buatSnapshot($transaksi, $jenis),
            'jenis' => $jenis,
            'nomorTerbitan' => $terbitanTerakhir ? ((int) $terbitanTerakhir->nomor_terbitan + 1) : 1,
            'salinan' => (bool) $terbitanTerakhir,
            'pratinjau' => true,
            'otomatisCetak' => false,
            'penerbitan' => null,
            'bolehMenerbitkan' => $this->bolehMenerbitkanTransaksi($transaksi, $request->user()),
            'kodeTransaksi' => $transaksi->kode_transaksi,
        ]);
    }

    public function terbitkan(Request $request, string $kode): View
    {
        $transaksiAwal = $this->temukanTransaksi($kode);
        $this->pastikanDapatMenerbitkan($transaksiAwal, $request->user());
        $data = $request->validate(['jenis_nota' => ['required', 'in:belum_dibayar,lunas']]);

        $penerbitan = DB::transaction(function () use ($transaksiAwal, $request, $data): PenerbitanNota {
            $transaksi = Transaksi::query()->whereKey($transaksiAwal->getKey())->lockForUpdate()->firstOrFail();
            $this->pastikanDapatMenerbitkan($transaksi, $request->user());
            $jenis = $this->jenisSesuaiPembayaran($transaksi->status_pembayaran);
            if ($jenis === 'belum_dibayar') {
                $this->pastikanNotaBelumDibayarSudahPernahDiterbitkan($transaksi);
            }
            if ($jenis !== $data['jenis_nota']) {
                throw ValidationException::withMessages(['jenis_nota' => 'Status pembayaran berubah sejak pratinjau. Periksa pratinjau terbaru sebelum menerbitkan nota.']);
            }

            $terbitanTerakhir = $this->queryTerbitan($transaksi, $jenis)->orderByDesc('nomor_terbitan')->lockForUpdate()->first();
            $nomor = $terbitanTerakhir ? (int) $terbitanTerakhir->nomor_terbitan + 1 : 1;
            if ($nomor === 1) {
                $snapshot = $this->buatSnapshot($transaksi, $jenis, true);
            } else {
                $snapshotAsli = $this->queryTerbitan($transaksi, $jenis)->where('nomor_terbitan', 1)->lockForUpdate()->first();
                if (! $snapshotAsli || ! is_array($snapshotAsli->data_nota_pada_saat_penerbitan)) {
                    abort(409, 'Snapshot asli tidak ditemukan; penerbitan ulang dihentikan agar isi historis tidak dibuat ulang.');
                }
                $snapshot = $snapshotAsli->data_nota_pada_saat_penerbitan;
            }

            $waktu = now('UTC');
            $penerbitan = PenerbitanNota::query()->create([
                'nomor_urutan_transaksi' => $transaksi->getKey(),
                'jenis_nota' => $jenis,
                'nomor_terbitan' => $nomor,
                'penanda_nota_salinan' => $nomor > 1,
                'nomor_pengguna_peminta' => $request->user()->getKey(),
                'waktu_permintaan_cetak' => $waktu,
                'ukuran_kertas' => '80mm',
                'data_nota_pada_saat_penerbitan' => $snapshot,
            ]);

            if ($transaksi->estimasi_dikunci_pada === null) {
                $transaksi->estimasi_dikunci_pada = $waktu;
                $transaksi->save();
            }

            return $penerbitan;
        }, 3);

        return view('nota.cetak', [
            'dataNota' => $penerbitan->data_nota_pada_saat_penerbitan,
            'jenis' => $penerbitan->jenis_nota,
            'nomorTerbitan' => $penerbitan->nomor_terbitan,
            'salinan' => $penerbitan->penanda_nota_salinan,
            'pratinjau' => false,
            'otomatisCetak' => true,
            'penerbitan' => $penerbitan,
            'bolehMenerbitkan' => true,
            'kodeTransaksi' => $transaksiAwal->kode_transaksi,
        ]);
    }

    public function riwayat(Request $request, string $kode): View
    {
        $transaksi = $this->temukanTransaksi($kode);
        $this->pastikanDapatMelihatSnapshot($transaksi, $request->user());

        return view('nota.riwayat', [
            'transaksi' => $transaksi,
            'penerbitan' => $this->queryTerbitan($transaksi)->orderBy('jenis_nota')->orderBy('nomor_terbitan')->get(),
        ]);
    }

    public function lihatSnapshot(Request $request, string $kode, PenerbitanNota $penerbitan): View
    {
        $transaksi = $this->temukanTransaksi($kode);
        abort_unless((int) $penerbitan->nomor_urutan_transaksi === (int) $transaksi->getKey(), 404);
        $this->pastikanDapatMelihatSnapshot($transaksi, $request->user());

        return view('nota.cetak', [
            'dataNota' => $penerbitan->data_nota_pada_saat_penerbitan,
            'jenis' => $penerbitan->jenis_nota,
            'nomorTerbitan' => $penerbitan->nomor_terbitan,
            'salinan' => $penerbitan->penanda_nota_salinan,
            'pratinjau' => false,
            'otomatisCetak' => false,
            'penerbitan' => $penerbitan,
            'bolehMenerbitkan' => $this->bolehMenerbitkanJenisSaatIni($transaksi, $request->user(), $penerbitan->jenis_nota),
            'kodeTransaksi' => $transaksi->kode_transaksi,
        ]);
    }

    private function temukanTransaksi(string $kode): Transaksi
    {
        return Transaksi::query()->where('kode_transaksi', $kode)->firstOrFail();
    }

    private function queryTerbitan(Transaksi $transaksi, ?string $jenis = null)
    {
        $query = PenerbitanNota::query()->where('nomor_urutan_transaksi', $transaksi->getKey());
        if ($jenis !== null) {
            $query->where('jenis_nota', $jenis);
        }

        return $query;
    }

    private function jenisSesuaiPembayaran(string $status): string
    {
        if (! in_array($status, ['belum_dibayar', 'lunas'], true)) {
            abort(409, 'Status pembayaran transaksi tidak valid untuk penerbitan nota.');
        }

        return $status;
    }

    private function buatSnapshot(Transaksi $transaksi, string $jenis, bool $kunciBaris = false): array
    {
        $queryPelanggan = DB::table('pelanggan')->where('nomor_pelanggan', $transaksi->nomor_pelanggan);
        $queryPembuat = Pengguna::query()->whereKey($transaksi->nomor_pengguna_pembuat);
        $pelanggan = ($kunciBaris ? $queryPelanggan->lockForUpdate() : $queryPelanggan)->first();
        $pembuat = ($kunciBaris ? $queryPembuat->lockForUpdate() : $queryPembuat)->first();
        abort_unless($pelanggan && $pembuat, 409, 'Data snapshot transaksi tidak lengkap.');

        $queryRincian = DB::table('rincian_transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())
            ->orderBy('nomor_rincian_transaksi');
        $rincian = $kunciBaris ? $queryRincian->lockForUpdate()->get() : $queryRincian->get();
        $baris = $rincian->map(fn ($item): array => [
            'nama_layanan' => $item->nama_layanan_saat_transaksi,
            'jumlah' => (int) $item->jumlah_layanan,
            'satuan' => $item->satuan_saat_transaksi,
            'tarif_per_satuan_rupiah' => (int) $item->tarif_satuan_saat_transaksi_rupiah,
            'subtotal_rupiah' => (int) $item->subtotal_rupiah,
        ])->all();
        if ($baris === []) {
            abort(409, 'Rincian transaksi tidak tersedia; nota tidak diterbitkan.');
        }

        $tanggalTransaksi = Carbon::parse($transaksi->getRawOriginal('waktu_transaksi'), 'UTC')
            ->timezone('Asia/Jakarta')->format('Y-m-d H:i:s');
        $snapshot = [
            'identitas_bisnis' => 'Azharilaundry',
            'nomor_pelanggan' => (int) $transaksi->nomor_pelanggan,
            'kode_pelanggan' => $pelanggan->kode_pelanggan,
            'nama_pelanggan' => $transaksi->nama_pelanggan_saat_transaksi,
            'nomor_telepon_pelanggan' => $transaksi->nomor_telepon_pelanggan_saat_transaksi,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'waktu_transaksi' => $tanggalTransaksi,
            'rincian' => $baris,
            'total_tagihan_rupiah' => (int) $transaksi->total_tagihan_rupiah,
            'tanggal_estimasi_selesai' => $transaksi->tanggal_estimasi_selesai->format('Y-m-d'),
            'nama_kasir_pembuat' => $pembuat->nama_lengkap,
            'jenis_nota' => $jenis,
            'status_pembayaran' => $jenis,
            'pembayaran' => null,
        ];

        if ($jenis === 'lunas') {
            $queryPembayaran = Pembayaran::query()->where('nomor_urutan_transaksi', $transaksi->getKey())
                ->where('status_catatan_pembayaran', 'sah');
            $pembayaran = ($kunciBaris ? $queryPembayaran->lockForUpdate() : $queryPembayaran)->first();
            abort_unless($pembayaran, 409, 'Catatan pembayaran Lunas yang sah tidak ditemukan.');
            $queryPenerima = Pengguna::query()->whereKey($pembayaran->nomor_pengguna_penerima_uang);
            $penerima = ($kunciBaris ? $queryPenerima->lockForUpdate() : $queryPenerima)->first();
            abort_unless($penerima, 409, 'Identitas Kasir penerima uang tidak tersedia.');
            $snapshot['pembayaran'] = [
                'nama_kasir_penerima_uang' => $penerima->nama_lengkap,
                'uang_diterima_rupiah' => (int) $pembayaran->uang_diterima_rupiah,
                'uang_kembalian_rupiah' => (int) $pembayaran->uang_kembalian_rupiah,
            ];
        }

        return $snapshot;
    }

    private function pastikanDapatMenerbitkan(Transaksi $transaksi, Pengguna $pengguna): void
    {
        abort_unless($this->bolehMenerbitkanTransaksi($transaksi, $pengguna), 403);
    }

    private function pastikanDapatMelihatSnapshot(Transaksi $transaksi, Pengguna $pengguna): void
    {
        if (in_array($pengguna->peran_pengguna, [Pengguna::PERAN_OWNER, Pengguna::PERAN_ADMIN], true)
            || $this->bolehMenerbitkanTransaksi($transaksi, $pengguna)) {
            return;
        }

        abort_unless($pengguna->peran_pengguna === Pengguna::PERAN_KASIR, 403);
        $awal = Carbon::now('Asia/Jakarta')->startOfDay()->subDays(4)->setTimezone('UTC');
        $waktu = $transaksi->waktu_transaksi;

        abort_unless(
            $transaksi->status_laundry !== 'sudah_diambil'
                && $waktu !== null
                && $waktu->betweenIncluded($awal, Carbon::now('UTC')),
            403
        );
    }

    private function bolehMenerbitkanJenisSaatIni(Transaksi $transaksi, Pengguna $pengguna, string $jenis): bool
    {
        return $this->bolehMenerbitkanTransaksi($transaksi, $pengguna)
            && $transaksi->status_pembayaran === $jenis;
    }

    private function bolehMenerbitkanTransaksi(Transaksi $transaksi, Pengguna $pengguna): bool
    {
        return $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN
            || (
                $pengguna->peran_pengguna === Pengguna::PERAN_KASIR
                && (int) $transaksi->nomor_pengguna_pembuat === (int) $pengguna->getKey()
            );
    }

    private function pastikanNotaBelumDibayarSudahPernahDiterbitkan(Transaksi $transaksi): void
    {
        $notaAsliHistoris = $this->queryTerbitan($transaksi, 'belum_dibayar')
            ->where('nomor_terbitan', 1)
            ->exists();

        abort_unless(
            $notaAsliHistoris,
            409,
            'Nota baru hanya dapat diterbitkan setelah pembayaran Lunas. Nota Belum Dibayar hanya dapat dicetak ulang jika riwayat aslinya sudah tersimpan.'
        );
    }
}
