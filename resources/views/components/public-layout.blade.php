@props(['title' => 'Warunghub'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Warunghub, direktori warung lokal di sekitar kampus. Cek cakupan antar, menu hari ini, dan susun pesanan lewat WhatsApp langsung ke warung.">
    <meta name="theme-color" content="#f7f6f1">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-body">
    <a href="#konten" class="skip-link">Lewati ke konten</a>

    <header class="site-header">
        <div class="wrap flex flex-wrap items-center justify-between gap-3 py-3 min-h-16">
            <a href="{{ route('home') }}" class="brand" aria-label="Warunghub, kembali ke beranda">
                <img class="brand-mark" src="{{ asset('images/warunghub-logo.png') }}" alt="" width="39" height="44" decoding="async">
                <span class="wordmark">Warung<span>hub</span></span>
            </a>

            <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-2">
                <a href="{{ route('home') }}" class="nav-link hidden sm:inline" @if(request()->routeIs('home') || request()->routeIs('warung.show')) aria-current="page" @endif>Beranda</a>
                <a href="{{ route('rekomendasi') }}" class="nav-link" @if(request()->routeIs('rekomendasi')) aria-current="page" @endif>Pilih Budget</a>
                @auth
                    <a href="{{ route(auth()->user()->homeRoute()) }}" class="btn btn-primary">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="nav-link" @if(request()->routeIs('login')) aria-current="page" @endif>Login</a>
                    <a href="{{ route('register') }}" class="btn btn-primary" @if(request()->routeIs('register')) aria-current="page" @endif>
                        <span class="hidden sm:inline">Daftar Pemilik Warung</span>
                        <span class="sm:hidden">Daftar</span>
                    </a>
                @endauth
                <button type="button" class="btn btn-ghost theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Aktifkan tema gelap" title="Ganti tema">
                    <svg data-theme-icon="dark" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                    <svg data-theme-icon="light" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                    </svg>
                </button>
            </nav>
        </div>
    </header>

    <main id="konten">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="wrap grid gap-6 py-9 sm:grid-cols-[1.4fr_1fr_1fr] sm:items-start">
            <div class="max-w-md">
                <a href="{{ route('home') }}" class="brand" aria-label="Warunghub, kembali ke beranda">
                    <img class="brand-mark" src="{{ asset('images/warunghub-logo.png') }}" alt="" width="39" height="44" decoding="async">
                    <span class="wordmark">Warung<span>hub</span></span>
                </a>
                <p class="mt-2">Direktori warung lokal untuk area kampus. Data menu dikonfirmasi admin dan pemilik warung.</p>
            </div>
            <div>
                <p class="eyebrow">Kredit</p>
                <ul class="footer-credits mt-2">
                    <li>Bintang Akbar Ramadhan</li>
                    <li>Abizar Fadhila Prasinda Faiz</li>
                    <li>Wikky Fawwaz Al Maki</li>
                </ul>
            </div>
            <div>
                <p class="eyebrow">Pemesanan</p>
                <p class="mt-2">Pemesanan dan pembayaran berlangsung langsung lewat WhatsApp warung.</p>
            </div>
        </div>
    </footer>
</body>
</html>
