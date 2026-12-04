@extends('layouts.auth')

@section('title', 'Masuk')
@section('auth-content')
    <span class="status-badge">Sistem operasional</span>
    <h2 style="margin-top:17px">Masuk ke akun</h2>
    <p class="auth-lead">Gunakan nama pengguna atau alamat surel akun internal Anda.</p>
    @if($errors->any())<div class="alert alert-error" role="alert"><span class="alert-mark">!</span><span>{{ $errors->first() }}</span></div>@endif
    <form method="post" action="{{ route('masuk.proses') }}">
        @csrf
        <div class="form-field"><label for="pengenal">Nama pengguna atau surel</label><input id="pengenal" name="pengenal" value="{{ old('pengenal') }}" autocomplete="username" required autofocus></div>
        <div class="form-field"><label for="kata_sandi">Kata sandi</label><input id="kata_sandi" name="kata_sandi" type="password" autocomplete="current-password" required></div>
        <div class="auth-links"><button class="button button-block" type="submit">Masuk</button></div>
    </form>
    <nav class="auth-links" aria-label="Bantuan akun"><a class="text-link" href="{{ route('kata-sandi.minta') }}">Lupa kata sandi?</a><a class="text-link" href="{{ route('kasir.reset.form') }}">Pemulihan akun Kasir</a></nav>
    <p class="auth-note">Akun dibuat oleh Admin. Tidak tersedia pendaftaran mandiri atau akun pelanggan.</p>
@endsection
