<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function indeks(Request $request): View
    {
        $pengguna = $request->user();
        $kasir = $pengguna->peran_pengguna === Pengguna::PERAN_KASIR;
        $cakupan = $this->cakupan($pengguna);
        // Periode historis Kasir mencakup pesanan yang dibuat sendiri atau pernah ditugaskan,
        // bukan hanya pekerjaan yang masih aktif. Admin dan Owner memakai seluruh outlet.
        $cakupanPeriode = $kasir ? $this->cakupanKasirSemua($pengguna) : $this->cakupan($pengguna);

        $sekarangJakarta = Carbon::now('Asia/Jakarta');
        [$awalHari, $awalBesok] = $this->rentangUtc($sekarangJakarta->toDateString());
        $awalMingguLokal = $sekarangJakarta->copy()->startOfWeek(Carbon::MONDAY);
        [$awalMinggu, $awalMingguBerikutnya] = $this->rentangUtc(
            $awalMingguLokal->toDateString(),
            $awalMingguLokal->copy()->addDays(6)->toDateString()
        );
        $awalBulanLokal = $sekarangJakarta->copy()->startOfMonth();
        [$awalBulan, $awalBulanBerikutnya] = $this->rentangUtc(
            $awalBulanLokal->toDateString(),
            $awalBulanLokal->copy()->endOfMonth()->toDateString()
        );

        $hariIni = clone $cakupanPeriode;
        $hariIni->where('t.waktu_transaksi', '>=', $awalHari)->where('t.waktu_transaksi', '<', $awalBesok);
        $mingguIni = clone $cakupanPeriode;
        $mingguIni->where('t.waktu_transaksi', '>=', $awalMinggu)->where('t.waktu_transaksi', '<', $awalMingguBerikutnya);
        $bulanIni = clone $cakupanPeriode;
        $bulanIni->where('t.waktu_transaksi', '>=', $awalBulan)->where('t.waktu_transaksi', '<', $awalBulanBerikutnya);

        $ringkasan = $this->agregat(clone $cakupan);
        $ringkasanKasir = $kasir ? $this->agregat(clone $cakupanPeriode) : null;
        $ringkasanHariIni = $this->agregat(clone $hariIni);
        $ringkasanMingguIni = $this->agregat(clone $mingguIni);
        $ringkasanBulanIni = $this->agregat(clone $bulanIni);
        $nominalPembayaran = $this->nominalPembayaran(clone $cakupanPeriode);
        $nominalPembayaranHariIni = $this->nominalPembayaran(clone $cakupanPeriode, $awalHari, $awalBesok);
        $nominalPembayaranMingguIni = $this->nominalPembayaran(clone $cakupanPeriode, $awalMinggu, $awalMingguBerikutnya);
        $nominalPembayaranBulanIni = $this->nominalPembayaran(clone $cakupanPeriode, $awalBulan, $awalBulanBerikutnya);

        $selesai = $kasir ? $this->querySelesai($pengguna)
            ->select('t.kode_transaksi', 't.total_tagihan_rupiah', 't.status_laundry', 't.status_pembayaran', 'selesai.waktu_selesai')
            ->orderByDesc('selesai.waktu_selesai')->limit(8)->get() : collect();
        $selesaiMingguIni = $kasir ? $this->agregatSelesai($pengguna, $awalMinggu, $awalMingguBerikutnya) : null;
        $selesaiBulanIni = $kasir ? $this->agregatSelesai($pengguna, $awalBulan, $awalBulanBerikutnya) : null;

        $daftar = (clone $cakupan)
            ->join('pengguna as pembuat', 'pembuat.nomor_pengguna', '=', 't.nomor_pengguna_pembuat')
            ->leftJoin('pengguna as penanggung_jawab', 'penanggung_jawab.nomor_pengguna', '=', 't.nomor_pengguna_kasir_penanggung_jawab')
            ->select(['t.kode_transaksi', 't.nama_pelanggan_saat_transaksi', 't.waktu_transaksi', 't.tanggal_estimasi_selesai', 't.status_laundry', 't.status_pembayaran', 'pembuat.nama_lengkap as nama_pembuat', 'penanggung_jawab.nama_lengkap as nama_penanggung_jawab']);

        if ($kasir) {
            $daftar->where(function (Builder $q): void {
                $q->where('t.status_laundry', '!=', 'sudah_diambil')->orWhere('t.status_pembayaran', 'belum_dibayar');
            });
        }

        $daftar = $daftar->orderBy('t.tanggal_estimasi_selesai')->orderByDesc('t.waktu_transaksi')->limit(8)->get();
        $penugasanAktif = $kasir ? null : DB::table('riwayat_penugasan_transaksi')->where('status_penugasan', 'aktif')->distinct()->count('nomor_urutan_transaksi');

        return view('dashboard', compact(
            'pengguna', 'kasir', 'ringkasan', 'ringkasanHariIni', 'ringkasanMingguIni', 'ringkasanBulanIni',
            'nominalPembayaran', 'nominalPembayaranHariIni', 'nominalPembayaranMingguIni', 'nominalPembayaranBulanIni', 'daftar', 'penugasanAktif', 'selesai', 'selesaiMingguIni', 'selesaiBulanIni', 'ringkasanKasir'
        ));
    }

    private function cakupan(Pengguna $pengguna): Builder
    {
        $query = DB::table('transaksi as t');
        if ($pengguna->peran_pengguna === Pengguna::PERAN_KASIR) {
            $query->where(function (Builder $q) use ($pengguna): void {
                $q->where(function (Builder $milik) use ($pengguna): void {
                    $milik->where('t.nomor_pengguna_pembuat', $pengguna->getKey())->where('t.status_laundry', '!=', 'sudah_diambil');
                })->orWhereExists(function (Builder $penugasan) use ($pengguna): void {
                    $penugasan->selectRaw('1')->from('riwayat_penugasan_transaksi as rp')
                        ->whereColumn('rp.nomor_urutan_transaksi', 't.nomor_urutan_transaksi')
                        ->where('rp.nomor_pengguna_kasir_yang_ditugaskan', $pengguna->getKey())
                        ->where('rp.status_penugasan', 'aktif');
                });
            });
        }

        return $query;
    }

    private function querySelesai(Pengguna $pengguna): Builder
    {
        return DB::table('transaksi as t')
            ->joinSub(DB::table('riwayat_perubahan_status_laundry as rs')
                ->where('rs.status_sesudahnya', 'sudah_diambil')
                ->select('rs.nomor_urutan_transaksi')->selectRaw('MAX(rs.waktu_perubahan) as waktu_selesai')
                ->groupBy('rs.nomor_urutan_transaksi'), 'selesai', 'selesai.nomor_urutan_transaksi', '=', 't.nomor_urutan_transaksi')
            ->where('t.status_laundry', 'sudah_diambil')->where('t.status_pembayaran', 'lunas')
            ->where(function (Builder $q) use ($pengguna): void {
                $q->where('t.nomor_pengguna_pembuat', $pengguna->getKey())
                    ->orWhereExists(function (Builder $p) use ($pengguna): void {
                        $p->selectRaw('1')->from('riwayat_penugasan_transaksi as rp')
                            ->whereColumn('rp.nomor_urutan_transaksi', 't.nomor_urutan_transaksi')
                            ->where('rp.nomor_pengguna_kasir_yang_ditugaskan', $pengguna->getKey());
                    });
            });
    }

    private function cakupanKasirSemua(Pengguna $pengguna): Builder
    {
        return DB::table('transaksi as t')->where(function (Builder $q) use ($pengguna): void {
            $q->where('t.nomor_pengguna_pembuat', $pengguna->getKey())
                ->orWhereExists(function (Builder $p) use ($pengguna): void {
                    $p->selectRaw('1')->from('riwayat_penugasan_transaksi as rp')
                        ->whereColumn('rp.nomor_urutan_transaksi', 't.nomor_urutan_transaksi')
                        ->where('rp.nomor_pengguna_kasir_yang_ditugaskan', $pengguna->getKey());
                });
        });
    }

    private function agregatSelesai(Pengguna $pengguna, string $awalUtc, string $akhirUtc): object
    {
        // Kelompokkan pesanan selesai berdasarkan tanggal transaksi dibuat,
        // sementara waktu_selesai tetap dipakai untuk urutan/tampilan riwayat.
        return $this->querySelesai($pengguna)->where('t.waktu_transaksi', '>=', $awalUtc)
            ->where('t.waktu_transaksi', '<', $akhirUtc)
            ->selectRaw('COUNT(DISTINCT t.nomor_urutan_transaksi) as jumlah_transaksi')
            ->selectRaw('COALESCE(SUM(t.total_tagihan_rupiah), 0) as total_tagihan_rupiah')->first();
    }

    private function agregat(Builder $query): object
    {
        return $query->selectRaw('COUNT(*) as total_transaksi')
            ->selectRaw("SUM(CASE WHEN t.status_laundry = 'diproses' THEN 1 ELSE 0 END) as jumlah_diproses")
            ->selectRaw("SUM(CASE WHEN t.status_laundry = 'siap_diambil' THEN 1 ELSE 0 END) as jumlah_siap_diambil")
            ->selectRaw("SUM(CASE WHEN t.status_laundry = 'sudah_diambil' THEN 1 ELSE 0 END) as jumlah_sudah_diambil")
            ->selectRaw("SUM(CASE WHEN t.status_pembayaran = 'belum_dibayar' THEN 1 ELSE 0 END) as jumlah_belum_dibayar")
            ->selectRaw("SUM(CASE WHEN t.status_pembayaran = 'lunas' THEN 1 ELSE 0 END) as jumlah_lunas")
            ->selectRaw('COALESCE(SUM(t.total_tagihan_rupiah), 0) as total_tagihan_rupiah')->first();
    }

    private function nominalPembayaran(Builder $transaksi, ?string $mulaiUtc = null, ?string $akhirUtc = null): int
    {
        $query = DB::table('pembayaran')
            ->where('status_catatan_pembayaran', 'sah')
            ->whereNotNull('nomor_transaksi_pembayaran_efektif')
            ->whereIn('nomor_urutan_transaksi', $transaksi->select('t.nomor_urutan_transaksi'));
        if ($mulaiUtc !== null && $akhirUtc !== null) {
            $query->where('waktu_penerimaan_uang', '>=', $mulaiUtc)->where('waktu_penerimaan_uang', '<', $akhirUtc);
        }

        return (int) $query->sum('jumlah_tagihan_dibayar_rupiah');
    }

    /** Return UTC-naive bounds for a Jakarta-local inclusive date range. */
    private function rentangUtc(string $mulai, ?string $selesai = null): array
    {
        $awal = Carbon::createFromFormat('!Y-m-d', $mulai, 'Asia/Jakarta')->startOfDay()->setTimezone('UTC')->format('Y-m-d H:i:s');
        $akhir = Carbon::createFromFormat('!Y-m-d', $selesai ?? $mulai, 'Asia/Jakarta')->addDay()->startOfDay()->setTimezone('UTC')->format('Y-m-d H:i:s');

        return [$awal, $akhir];
    }
}
