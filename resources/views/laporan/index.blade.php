@extends('layouts.app')

@section('title', 'Laporan Transaksi')
@section('breadcrumb', 'Laporan transaksi')

@section('content')
    <div class="page-heading">
        <div><h1>Laporan transaksi</h1><p>Data historis menggunakan snapshot transaksi. Tanggal operasional mengikuti Asia/Jakarta.</p></div>
        <div class="heading-actions"><a class="button button-secondary" href="{{ route('laporan.csv', request()->query()) }}"><x-ui.icon name="report" /> Unduh CSV</a></div>
    </div>

    <form class="panel form-grid" method="get" action="{{ route('laporan.index') }}" aria-label="Filter laporan transaksi">
        <div class="form-field"><label for="tanggal_mulai">Tanggal mulai</label><input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ $filter['tanggal_mulai'] ?? '' }}"></div>
        <div class="form-field"><label for="tanggal_selesai">Tanggal selesai</label><input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ $filter['tanggal_selesai'] ?? '' }}"></div>
        <div class="form-field"><label for="status_laundry">Status laundry</label><select id="status_laundry" name="status_laundry"><option value="">Semua status</option>@foreach(['diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil', 'sudah_diambil' => 'Sudah Diambil'] as $nilai => $label)<option value="{{ $nilai }}" @selected(($filter['status_laundry'] ?? '') === $nilai)>{{ $label }}</option>@endforeach</select></div>
        <div class="form-field"><label for="status_pembayaran">Status pembayaran</label><select id="status_pembayaran" name="status_pembayaran"><option value="">Semua status</option>@foreach(['belum_dibayar' => 'Belum Dibayar', 'lunas' => 'Lunas'] as $nilai => $label)<option value="{{ $nilai }}" @selected(($filter['status_pembayaran'] ?? '') === $nilai)>{{ $label }}</option>@endforeach</select></div>
        <div class="form-field"><label for="nomor_layanan">Layanan</label><select id="nomor_layanan" name="nomor_layanan"><option value="">Semua layanan</option>@foreach($layanan as $item)<option value="{{ $item->nomor_layanan }}" @selected((string) ($filter['nomor_layanan'] ?? '') === (string) $item->nomor_layanan)>{{ $item->nama_layanan }}</option>@endforeach</select></div>
        <div class="form-actions span-full"><button class="button" type="submit">Terapkan filter</button><a class="button button-secondary" href="{{ route('laporan.index') }}">Bersihkan</a></div>
    </form>

    <section class="stats-grid" aria-label="Ringkasan hasil laporan">
        <article class="stat-card"><div class="stat-top">Transaksi cocok</div><div class="stat-value">{{ (int) $ringkasan->jumlah_transaksi }}</div><div class="stat-foot">Transaksi unik</div><div class="stat-accent"></div></article>
        <article class="stat-card"><div class="stat-top">Total tagihan transaksi</div><div class="stat-value">Rp{{ number_format((int) $ringkasan->total_tagihan_rupiah, 0, ',', '.') }}</div><div class="stat-foot">Tidak dipengaruhi jumlah rincian</div><div class="stat-accent"></div></article>
        <article class="stat-card"><div class="stat-top">Pembayaran sah efektif</div><div class="stat-value">Rp{{ number_format($nominalPembayaranSah, 0, ',', '.') }}</div><div class="stat-foot">Tidak termasuk uang kembalian</div><div class="stat-accent"></div></article>
    </section>

    @if(!empty($filter['nomor_layanan']))
        <div class="notice"><span class="alert-mark" aria-hidden="true">i</span><div>Filter layanan menentukan transaksi dan subtotal rincian yang cocok. Total tagihan dan pembayaran sah tetap pada tingkat transaksi penuh; pembayaran tidak dialokasikan ke layanan.</div></div>
    @endif

    <section class="panel">
        <div class="panel-heading"><div><h2>Rincian transaksi</h2><p>Subtotal rincian sesuai filter ditampilkan terpisah dari total tagihan.</p></div><a class="text-link" href="{{ route('laporan.csv', request()->query()) }}">Ekspor filter ini</a></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Nomor transaksi</th><th>Tanggal transaksi</th><th>Nama pelanggan</th><th>Kasir pembuat</th><th>Kasir penanggung jawab</th><th>Jumlah rincian</th><th>Subtotal layanan terpilih</th><th>Total tagihan transaksi</th><th>Status laundry</th><th>Status pembayaran</th><th>Estimasi selesai</th></tr></thead>
                <tbody>
                @forelse($baris as $item)
                    <tr>
                        <td><a class="cell-main mono" href="{{ route('transaksi.detail', $item->kode_transaksi) }}">{{ $item->kode_transaksi }}</a></td>
                        <td>{{ \Illuminate\Support\Carbon::parse($item->waktu_transaksi, 'UTC')->setTimezone('Asia/Jakarta')->format('Y-m-d H:i') }}</td>
                        <td>{{ $item->nama_pelanggan_saat_transaksi }}</td>
                        <td>{{ $item->nama_pembuat }}</td>
                        <td>{{ $item->nama_penanggung_jawab ?: '—' }}</td>
                        <td>{{ (int) $item->jumlah_rincian_layanan }}</td>
                        <td>Rp{{ number_format((int) $item->subtotal_layanan_terpilih, 0, ',', '.') }}</td>
                        <td>Rp{{ number_format((int) $item->total_tagihan_rupiah, 0, ',', '.') }}</td>
                        <td><span class="status-badge">{{ ['diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil', 'sudah_diambil' => 'Sudah Diambil'][$item->status_laundry] ?? $item->status_laundry }}</span></td>
                        <td><span @class(['status-badge', 'status-paid' => $item->status_pembayaran === 'lunas', 'status-unpaid' => $item->status_pembayaran === 'belum_dibayar'])>{{ $item->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Dibayar' }}</span></td>
                        <td>{{ \Illuminate\Support\Carbon::parse($item->tanggal_estimasi_selesai)->format('Y-m-d') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11"><div class="empty-state">Tidak ada transaksi yang sesuai filter.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $baris->links() }}</div>
    </section>
    <p class="field-hint">CSV memakai UTF-8 BOM, koma, tanggal ISO, Rupiah integer, dan escaping RFC 4180 sebagai default teknis sementara. Nomor telepon tidak disertakan.</p>
@endsection
