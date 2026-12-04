@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Dashboard {{ $kasir ? 'Kasir' : 'Operasional' }}</h1>
            <p>Ringkasan operasional sesuai peran dan kewenangan akun Anda.</p>
        </div>
        <div class="heading-actions">
            <a class="button button-secondary" href="{{ route('transaksi.index') }}">Daftar transaksi</a>
            @if($kasir)
                <a class="button" href="{{ route('transaksi.buat') }}"><x-ui.icon name="plus" /> Transaksi baru</a>
            @else
                <a class="button" href="{{ route('laporan.index') }}"><x-ui.icon name="report" /> Laporan transaksi</a>
            @endif
        </div>
    </div>

    @if($kasir)
        <div class="notice"><span class="alert-mark" aria-hidden="true">i</span><div><strong>Cakupan data Kasir</strong><br>Hanya transaksi yang Anda buat dan belum diambil, atau yang sedang ditugaskan aktif kepada Anda.</div></div>
        <section aria-labelledby="ringkasan-kasir">
            <div class="panel-heading"><div><h2 id="ringkasan-kasir">Pekerjaan dalam kewenangan Anda</h2><p>Jumlah dihitung dari transaksi unik.</p></div></div>
            <div class="stats-grid">
                <article class="stat-card"><div class="stat-top">Diproses</div><div class="stat-value">{{ (int) $ringkasan->jumlah_diproses }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Siap Diambil</div><div class="stat-value">{{ (int) $ringkasan->jumlah_siap_diambil }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Sudah ditangani</div><div class="stat-value">{{ (int) $ringkasan->jumlah_sudah_diambil }}</div><div class="stat-foot">Sesuai cakupan pembuat atau penugasan aktif</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Belum Dibayar</div><div class="stat-value">{{ (int) $ringkasan->jumlah_belum_dibayar }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Lunas</div><div class="stat-value">{{ (int) $ringkasan->jumlah_lunas }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Total tagihan</div><div class="stat-value">Rp{{ number_format((int) $ringkasan->total_tagihan_rupiah, 0, ',', '.') }}</div><div class="stat-foot">Nilai transaksi dalam cakupan Anda</div><div class="stat-accent"></div></article>
            </div>
        </section>
        <section aria-labelledby="ringkasan-selesai" class="panel">
            <div class="panel-heading"><div><h2 id="ringkasan-selesai">Ringkasan transaksi selesai</h2><p>Selesai berarti status sudah diambil dan pembayaran lunas; minggu/bulan mengikuti tanggal pesanan dibuat.</p></div></div>
            <div class="stats-grid">
                <article class="stat-card"><div class="stat-top">Selesai · pesanan minggu ini</div><div class="stat-value">{{ (int) $selesaiMingguIni->jumlah_transaksi }}</div><div class="stat-foot">Sudah diambil dan lunas</div></article>
                <article class="stat-card"><div class="stat-top">Selesai · pesanan bulan ini</div><div class="stat-value">{{ (int) $selesaiBulanIni->jumlah_transaksi }}</div><div class="stat-foot">Sudah diambil dan lunas</div></article>
                <article class="stat-card"><div class="stat-top">Transaksi lunas</div><div class="stat-value">{{ (int) $ringkasanKasir->jumlah_lunas }}</div><div class="stat-foot">Seluruh riwayat dalam cakupan</div></article>
                <article class="stat-card"><div class="stat-top">Total nilai transaksi</div><div class="stat-value">Rp{{ number_format((int) $ringkasanKasir->total_tagihan_rupiah, 0, ',', '.') }}</div><div class="stat-foot">Seluruh cakupan Kasir</div></article>
            </div>
            <div class="panel-heading"><div><h3>Riwayat transaksi selesai</h3><p>Riwayat tetap tersimpan terpisah dari pekerjaan aktif.</p></div></div>
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Transaksi</th><th>Selesai</th><th>Total</th></tr></thead><tbody>
            @forelse($selesai as $item)
                <tr><td><a class="cell-main mono" href="{{ route('transaksi.detail', $item->kode_transaksi) }}">{{ $item->kode_transaksi }}</a></td><td>{{ \Illuminate\Support\Carbon::parse($item->waktu_selesai, 'UTC')->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</td><td>Rp{{ number_format((int) $item->total_tagihan_rupiah, 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="3"><div class="empty-state">Belum ada transaksi selesai dalam cakupan Anda.</div></td></tr>
            @endforelse
            </tbody></table></div>
        </section>
    @else
        <section aria-labelledby="ringkasan-outlet">
            <div class="panel-heading"><div><h2 id="ringkasan-outlet">Ringkasan seluruh outlet</h2><p>Agregasi transaksi tidak menggandakan rincian layanan.</p></div></div>
            <div class="stats-grid four">
                <article class="stat-card"><div class="stat-top">Total transaksi</div><div class="stat-value">{{ (int) $ringkasan->total_transaksi }}</div><div class="stat-foot">Seluruh status</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Diproses</div><div class="stat-value">{{ (int) $ringkasan->jumlah_diproses }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Siap Diambil</div><div class="stat-value">{{ (int) $ringkasan->jumlah_siap_diambil }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Sudah Diambil</div><div class="stat-value">{{ (int) $ringkasan->jumlah_sudah_diambil }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Belum Dibayar</div><div class="stat-value">{{ (int) $ringkasan->jumlah_belum_dibayar }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Lunas</div><div class="stat-value">{{ (int) $ringkasan->jumlah_lunas }}</div><div class="stat-foot">Transaksi</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Total tagihan</div><div class="stat-value">Rp{{ number_format((int) $ringkasan->total_tagihan_rupiah, 0, ',', '.') }}</div><div class="stat-foot">Nilai seluruh tagihan</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Pembayaran sah efektif</div><div class="stat-value">Rp{{ number_format($nominalPembayaran, 0, ',', '.') }}</div><div class="stat-foot">Tidak termasuk kembalian</div><div class="stat-accent"></div></article>
                <article class="stat-card"><div class="stat-top">Penugasan aktif</div><div class="stat-value">{{ (int) $penugasanAktif }}</div><div class="stat-foot">Transaksi unik</div><div class="stat-accent"></div></article>
            </div>
        </section>
    @endif

    <section aria-labelledby="ringkasan-periode">
        <div class="panel-heading"><div><h2 id="ringkasan-periode">Ringkasan periode · Asia/Jakarta</h2><p>Jumlah dan tagihan dikelompokkan menurut waktu pesanan dibuat; pembayaran sah mengikuti waktu penerimaan uang.</p></div></div>
        <div class="stats-grid">
            <article class="stat-card"><div class="stat-top">Hari ini · {{ now('Asia/Jakarta')->format('d-m-Y') }}</div><div class="stat-value">{{ (int) $ringkasanHariIni->total_transaksi }}</div><div class="stat-foot">Transaksi dibuat · total tagihan Rp{{ number_format((int) $ringkasanHariIni->total_tagihan_rupiah, 0, ',', '.') }}</div><div class="stat-foot">Pembayaran sah efektif: Rp{{ number_format($nominalPembayaranHariIni, 0, ',', '.') }}</div><div class="stat-accent"></div></article>
            <article class="stat-card"><div class="stat-top">Minggu ini · {{ now('Asia/Jakarta')->startOfWeek(1)->format('d-m') }}–{{ now('Asia/Jakarta')->endOfWeek(1)->format('d-m-Y') }}</div><div class="stat-value">{{ (int) $ringkasanMingguIni->total_transaksi }}</div><div class="stat-foot">Transaksi dibuat · total tagihan Rp{{ number_format((int) $ringkasanMingguIni->total_tagihan_rupiah, 0, ',', '.') }}</div><div class="stat-foot">Pembayaran sah efektif: Rp{{ number_format($nominalPembayaranMingguIni, 0, ',', '.') }}</div><div class="stat-accent"></div></article>
            <article class="stat-card"><div class="stat-top">Bulan ini · {{ now('Asia/Jakarta')->format('m/Y') }}</div><div class="stat-value">{{ (int) $ringkasanBulanIni->total_transaksi }}</div><div class="stat-foot">Transaksi dibuat · total tagihan Rp{{ number_format((int) $ringkasanBulanIni->total_tagihan_rupiah, 0, ',', '.') }}</div><div class="stat-foot">Pembayaran sah efektif: Rp{{ number_format($nominalPembayaranBulanIni, 0, ',', '.') }}</div><div class="stat-accent"></div></article>
        </div>
    </section>

    <section class="panel" aria-labelledby="aktivitas-terbaru">
        <div class="panel-heading">
            <div><h2 id="aktivitas-terbaru">{{ $kasir ? 'Pekerjaan yang perlu diperhatikan' : 'Aktivitas transaksi terbaru' }}</h2><p>{{ $kasir ? 'Daftar dibatasi pada transaksi dalam cakupan Anda.' : 'Transaksi terbaru untuk pemantauan operasional.' }}</p></div>
            @if(! $kasir)<a class="text-link" href="{{ route('transaksi.index') }}">Lihat semua</a>@endif
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Transaksi</th><th>Pelanggan</th><th>Status laundry</th><th>Pembayaran</th><th>Estimasi selesai</th><th>Kasir</th></tr></thead>
                <tbody>
                @forelse($daftar as $item)
                    <tr>
                        <td><a class="cell-main mono" href="{{ route('transaksi.detail', $item->kode_transaksi) }}">{{ $item->kode_transaksi }}</a><div class="cell-sub">{{ \Illuminate\Support\Carbon::parse($item->waktu_transaksi, 'UTC')->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</div></td>
                        <td>{{ $item->nama_pelanggan_saat_transaksi }}</td>
                        <td><span class="status-badge">{{ ['diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil', 'sudah_diambil' => 'Sudah Diambil'][$item->status_laundry] ?? $item->status_laundry }}</span></td>
                        <td><span @class(['status-badge', 'status-paid' => $item->status_pembayaran === 'lunas', 'status-unpaid' => $item->status_pembayaran === 'belum_dibayar'])>{{ $item->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Dibayar' }}</span></td>
                        <td>{{ \Illuminate\Support\Carbon::parse($item->tanggal_estimasi_selesai)->format('d-m-Y') }}</td>
                        <td>{{ $item->nama_penanggung_jawab ?: $item->nama_pembuat }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state">{{ $kasir ? 'Tidak ada transaksi aktif dalam cakupan Anda. Transaksi yang sudah diambil tetap tersimpan dan tidak ditampilkan di daftar pekerjaan ini.' : 'Belum ada pekerjaan pada cakupan ini.' }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="field-hint">Pembayaran sah efektif dijumlahkan dari tagihan pada catatan pembayaran yang sah. Uang kembalian tidak dihitung.</p>
    </section>
@endsection
