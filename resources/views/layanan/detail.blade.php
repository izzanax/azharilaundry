@extends('layouts.app')

@section('title', 'Detail Layanan')
@section('breadcrumb', 'Layanan & harga / Detail')

@section('content')
    <div class="page-heading"><div><h1>{{ $layanan->nama_layanan }}</h1><p>Rincian layanan dan tarif.</p></div><a class="button button-secondary" href="{{ route('layanan.index') }}">Kembali ke daftar</a></div>
    <section class="panel">
        <dl class="summary-grid">
            <div><dt>Nama layanan</dt><dd>{{ $layanan->nama_layanan }}</dd></div>
            <div><dt>Status</dt><dd>{{ $layanan->status_layanan_aktif ? 'Aktif' : 'Nonaktif' }}</dd></div>
            <div><dt>Deskripsi</dt><dd>{{ $layanan->deskripsi_layanan ?: '—' }}</dd></div>
            <div><dt>Satuan</dt><dd>{{ $layanan->satuan_perhitungan }}</dd></div>
            <div><dt>Harga</dt><dd>Rp{{ number_format($layanan->tarif_per_satuan_rupiah, 0, ',', '.') }} / {{ $layanan->satuan_perhitungan }}</dd></div>
            <div><dt>Estimasi pengerjaan</dt><dd>{{ $layanan->lama_pengerjaan_hari }} hari kalender</dd></div>
        </dl>
        @if(auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_ADMIN)
            <a class="button" href="{{ route('layanan.index') }}#form-layanan">Kembali ke manajemen layanan</a>
        @endif
    </section>
@endsection
