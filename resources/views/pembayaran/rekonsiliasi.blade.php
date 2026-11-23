@extends('layouts.app')

@section('title', 'Rekonsiliasi pembayaran')
@section('breadcrumb', 'Pembayaran / Rekonsiliasi')

@section('content')
    <div class="page-heading"><div><h1>Rekonsiliasi pencatatan pembayaran</h1><p>Dokumentasikan hasil pemeriksaan dan pihak yang menerima uang.</p></div></div>
    <section class="panel">
        <div class="panel-heading"><div><h2>Transaksi {{ $transaksi->kode_transaksi }}</h2><p>Tagihan Rp{{ number_format($transaksi->total_tagihan_rupiah, 0, ',', '.') }}</p></div></div>
        <div class="notice"><span class="alert-mark">i</span><span>Gunakan alur ini setelah Admin memeriksa bukti uang diterima. Penerima uang dan Admin pemeriksa dicatat terpisah.</span></div>
        <form class="form-grid" method="post" action="{{ route('admin.pembayaran.rekonsiliasi', $transaksi) }}">
            @csrf
            <div class="form-field span-full"><label for="nomor_pengguna_kasir_penerima_uang">Kasir penerima uang</label><select id="nomor_pengguna_kasir_penerima_uang" name="nomor_pengguna_kasir_penerima_uang" required>@foreach($kasir as $akun)<option value="{{ $akun->getKey() }}" @selected(old('nomor_pengguna_kasir_penerima_uang') == $akun->getKey())>{{ $akun->nama_lengkap }}</option>@endforeach</select></div>
            <div class="form-field"><label for="jumlah_uang_diterima_rupiah">Uang yang diterima</label><input id="jumlah_uang_diterima_rupiah" type="number" min="1" step="1" name="jumlah_uang_diterima_rupiah" value="{{ old('jumlah_uang_diterima_rupiah') }}" required></div>
            <div class="form-field span-full"><label for="kunci_pencegah_pencatatan_pembayaran_ganda">Kunci idempotensi dari formulir pembayaran</label><input id="kunci_pencegah_pencatatan_pembayaran_ganda" class="mono" name="kunci_pencegah_pencatatan_pembayaran_ganda" value="{{ old('kunci_pencegah_pencatatan_pembayaran_ganda', request('kunci')) }}" required></div>
            <div class="form-field"><label for="alasan_pemeriksaan">Alasan pemeriksaan</label><textarea id="alasan_pemeriksaan" name="alasan_pemeriksaan" required>{{ old('alasan_pemeriksaan') }}</textarea></div>
            <div class="form-field"><label for="hasil_pemeriksaan">Hasil pemeriksaan</label><textarea id="hasil_pemeriksaan" name="hasil_pemeriksaan" required>{{ old('hasil_pemeriksaan') }}</textarea></div>
            <div class="form-actions span-full"><button class="button" type="submit">Simpan rekonsiliasi</button></div>
        </form>
    </section>
@endsection
