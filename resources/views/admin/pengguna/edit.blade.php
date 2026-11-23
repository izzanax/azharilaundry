@extends('layouts.app')

@section('title', 'Edit Akun Kasir')
@section('breadcrumb', 'Pengelolaan / Akun Kasir / Edit')

@section('content')
    <div class="page-heading"><div><h1>Edit akun Kasir</h1><p>Perubahan hanya berlaku pada informasi akun Kasir ini.</p></div><a class="button button-secondary" href="{{ route('admin.pengguna.index') }}">Kembali ke daftar</a></div>
    <section class="panel">
        <form class="form-grid" method="post" action="{{ route('admin.pengguna.ubah', $akun) }}">
            @csrf @method('PUT')
            <div class="form-field"><label for="nama_lengkap">Nama lengkap</label><input id="nama_lengkap" name="nama_lengkap" maxlength="150" value="{{ old('nama_lengkap', $akun->nama_lengkap) }}" required></div>
            <div class="form-field"><label for="nama_pengguna">Nama pengguna</label><input id="nama_pengguna" name="nama_pengguna" maxlength="80" value="{{ old('nama_pengguna', $akun->nama_pengguna) }}" autocomplete="username" required></div>
            <div class="form-field span-full"><label for="alamat_surel">Alamat surel (opsional)</label><input id="alamat_surel" type="email" name="alamat_surel" maxlength="100" value="{{ old('alamat_surel', $akun->alamat_surel) }}" autocomplete="email"></div>
            <div class="form-actions span-full"><button class="button" type="submit">Simpan perubahan</button></div>
        </form>
    </section>
@endsection
