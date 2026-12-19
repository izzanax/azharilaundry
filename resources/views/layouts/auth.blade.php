<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Akun') — Azharilaundry</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-brand" aria-label="Tentang Azharilaundry">
            <a class="brand-mark" href="{{ route('masuk') }}" aria-label="Azharilaundry — halaman masuk">
                <span class="brand-symbol" aria-hidden="true">AZ</span><span>Azharilaundry</span>
            </a>
            <div class="brand-copy">
                <p class="eyebrow">Sistem operasional laundry</p>
                <h1>Semua proses laundry, lebih teratur.</h1>
                <p>Kelola pesanan, pembayaran tunai, status pengerjaan, nota, dan laporan outlet dalam satu sistem.</p>
                <ul class="brand-points" aria-label="Fitur Azharilaundry">
                    <li><span class="brand-dot" aria-hidden="true"></span>Transaksi terstruktur</li>
                    <li><span class="brand-dot" aria-hidden="true"></span>Status mudah dipantau</li>
                    <li><span class="brand-dot" aria-hidden="true"></span>Nota siap dicetak</li>
                </ul>
            </div>
            <p class="brand-foot">© {{ now('Asia/Jakarta')->format('Y') }} Azharilaundry · Operasional internal</p>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <div class="auth-brand-small"><span class="brand-symbol" aria-hidden="true">AZ</span><strong>Azharilaundry</strong></div>
                @if(session('status'))<div class="alert alert-success" role="status"><span class="alert-mark" aria-hidden="true">✓</span><span>{{ session('status') }}</span></div>@endif
                @yield('auth-content')
            </div>
        </section>
    </main>
</body>
</html>
