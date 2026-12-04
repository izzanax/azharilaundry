@extends('layouts.auth')

@section('title', 'Buat Kata Sandi Baru')
@section('auth-content')
    <h2>Buat kata sandi baru</h2>
    <p class="auth-lead">Pilih kata sandi baru untuk akun internal Anda.</p>
    @if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('kata-sandi.reset') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="form-field"><label for="alamat_surel">Alamat surel</label><input id="alamat_surel" type="email" name="alamat_surel" value="{{ $alamatSurel }}" maxlength="100" autocomplete="email" required></div>
        <div class="form-field"><label for="kata_sandi">Kata sandi baru</label><input id="kata_sandi" type="password" name="kata_sandi" minlength="12" autocomplete="new-password" required>@error('kata_sandi')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="form-field"><label for="kata_sandi_confirmation">Ulangi kata sandi</label><input id="kata_sandi_confirmation" type="password" name="kata_sandi_confirmation" minlength="12" autocomplete="new-password" required></div>
        <button class="button button-block" type="submit">Simpan kata sandi</button>
    </form>
@endsection
