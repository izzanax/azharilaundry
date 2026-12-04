@extends('layouts.auth')

@section('title', 'Pemulihan Akun Kasir')
@section('auth-content')
    <h2>Pemulihan akun Kasir</h2>
    <p class="auth-lead">Admin perlu memverifikasi identitas dan memberikan kode secara langsung. Masukkan kode dan kata sandi baru secara pribadi.</p>
    @if($errors->any())<div class="alert alert-error" role="alert"><span class="alert-mark">!</span><span>{{ $errors->first() }}</span></div>@endif
    <form method="post" action="{{ route('kasir.reset') }}">
        @csrf
        <div class="form-field"><label for="nama_pengguna">Nama pengguna</label><input id="nama_pengguna" name="nama_pengguna" value="{{ old('nama_pengguna') }}" maxlength="80" autocomplete="username" required></div>
        <div class="form-field"><label for="kode">Kode pemulihan</label><input id="kode" name="kode" value="{{ old('kode') }}" minlength="64" maxlength="64" autocomplete="one-time-code" required>@error('kode')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="form-field"><label for="kata_sandi">Kata sandi baru</label><input id="kata_sandi" type="password" name="kata_sandi" minlength="12" autocomplete="new-password" required>@error('kata_sandi')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="form-field"><label for="kata_sandi_confirmation">Ulangi kata sandi</label><input id="kata_sandi_confirmation" type="password" name="kata_sandi_confirmation" minlength="12" autocomplete="new-password" required></div>
        <button class="button button-block" type="submit">Simpan kata sandi</button>
    </form>
    <p class="auth-note">Admin tidak akan melihat kata sandi baru Anda.</p>
    <p class="auth-links"><a class="text-link" href="{{ route('masuk') }}">Kembali ke halaman masuk</a></p>
@endsection
