@extends('layouts.app')

@section('title', 'Detail Akun Kasir')
@section('breadcrumb', 'Pengelolaan / Akun Kasir / Detail')

@section('content')
    <div class="page-heading"><div><h1>Detail akun Kasir</h1><p>Informasi akun tanpa menampilkan kata sandi.</p></div><a class="button button-secondary" href="{{ route('admin.pengguna.index') }}">Kembali ke daftar</a></div>
    <section class="panel">
        <dl class="summary-grid">
            <div><dt>Nama lengkap</dt><dd>{{ $akun->nama_lengkap }}</dd></div>
            <div><dt>Nama pengguna</dt><dd class="mono">{{ $akun->nama_pengguna }}</dd></div>
            <div><dt>Alamat surel</dt><dd>{{ $akun->alamat_surel ?: 'Tidak diisi' }}</dd></div>
            <div><dt>Peran</dt><dd>Kasir</dd></div>
            <div><dt>Status akun</dt><dd>{{ $akun->status_akun_aktif ? 'Aktif' : 'Nonaktif' }}</dd></div>
            <div><dt>Terdaftar</dt><dd>{{ $akun->dibuat_pada?->format('d-m-Y H:i') ?? '—' }}</dd></div>
        </dl>
        <div class="form-actions"><a class="button" href="{{ route('admin.pengguna.edit', $akun) }}">Edit informasi akun</a></div>
    </section>
@endsection
