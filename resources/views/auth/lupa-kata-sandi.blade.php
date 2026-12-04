@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')
@section('auth-content')
    <h2>Minta tautan reset</h2>
    <p class="auth-lead">Masukkan surel akun Anda. Jika terdaftar, petunjuk reset akan dikirim.</p>
    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('kata-sandi.kirim') }}">
        @csrf
        <div class="form-field"><label for="alamat_surel">Alamat surel</label><input id="alamat_surel" type="email" name="alamat_surel" value="{{ old('alamat_surel') }}" maxlength="100" autocomplete="email" required>@error('alamat_surel')<span class="field-error">{{ $message }}</span>@enderror</div>
        <button class="button button-block" type="submit">Kirim petunjuk</button>
    </form>
    <p class="auth-links"><a class="text-link" href="{{ route('masuk') }}">Kembali ke halaman masuk</a></p>
@endsection
