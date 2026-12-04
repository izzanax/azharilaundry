@extends('layouts.app')

@section('title', 'Pembayaran tercatat')
@section('breadcrumb', 'Transaksi / Pembayaran tercatat')

@section('content')
    <div class="page-heading"><div><h1>Pembayaran berhasil tercatat</h1><p>Catatan pembayaran sudah tersimpan.</p></div></div>
    <section class="panel payment-result">
        <span class="status-badge status-paid">Lunas</span>
        <dl class="summary-grid">
            <div><dt>Nomor transaksi</dt><dd>{{ $transaksi->kode_transaksi }}</dd></div>
            <div><dt>Uang diterima</dt><dd>Rp{{ number_format($pembayaran->uang_diterima_rupiah, 0, ',', '.') }}</dd></div>
            <div><dt>Kembalian</dt><dd>Rp{{ number_format($pembayaran->uang_kembalian_rupiah, 0, ',', '.') }}</dd></div>
            <div><dt>Penerima dan pencatat</dt><dd>{{ auth()->user()->nama_lengkap }}</dd></div>
        </dl>
        <a class="button" href="{{ route('transaksi.selesai', $transaksi->getKey()) }}">Kembali ke transaksi</a>
    </section>
@endsection
