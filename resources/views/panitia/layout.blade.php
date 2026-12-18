<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#14633f">
    <title>@yield('title', 'Panitia RT') - E-Voting Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/panitia.css') }}">
</head>
<body class="pt-app">
    <div class="pt-wrap">
        <header class="pt-header">
            <a class="pt-brand" href="{{ route('panitia.dashboard') }}">
                <span class="pt-logo" aria-hidden="true">EV</span>
                <span><strong>Panitia RT</strong><small>Kelurahan Parit Mayor</small></span>
            </a>
            <a class="pt-header-profile" href="{{ route('panitia.profile') }}" aria-label="Buka profil">
                @if (auth()->user()?->foto_url)
                    <img src="{{ auth()->user()->foto_url }}" alt="">
                @else
                    {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                @endif
            </a>
        </header>

        <main class="pt-main">
            @if (session('success'))
                <div class="pt-alert pt-alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="pt-alert pt-alert-error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="pt-alert pt-alert-error" role="alert">
                    <strong>Periksa kembali data yang diisi.</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>

    <nav class="pt-bottom-nav" aria-label="Navigasi utama">
        <a href="{{ route('panitia.dashboard') }}" @class(['is-active' => request()->routeIs('panitia.dashboard')])>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/></svg>
            <span>Beranda</span>
        </a>
        <a href="{{ route('panitia.warga.index') }}" @class(['is-active' => request()->routeIs('panitia.warga.*')])>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5.5a3 3 0 0 1 0 5.8M18 14a5 5 0 0 1 3 4.5V20"/></svg>
            <span>Data Warga</span>
        </a>
        <a href="{{ route('panitia.report') }}" @class(['is-active' => request()->routeIs('panitia.report*')])>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10m8 10V4m8 16v-7M2 20h20"/></svg>
            <span>Laporan</span>
        </a>
        <a href="{{ route('panitia.profile') }}" @class(['is-active' => request()->routeIs('panitia.profile*')])>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            <span>Profil</span>
        </a>
    </nav>
    <script>
        document.querySelectorAll('form').forEach((form) => {
            form.addEventListener('submit', () => {
                const button = form.querySelector('button[type="submit"]');
                if (!button || button.disabled) {
                    return;
                }

                button.disabled = true;
                button.classList.add('pt-is-loading');
                button.setAttribute('aria-busy', 'true');
                button.dataset.originalText = button.textContent.trim();
                button.textContent = 'Memproses...';
            });
        });
    </script>
</body>
</html>
