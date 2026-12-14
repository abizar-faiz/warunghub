@props(['title' => 'Admin Warunghub'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a href="#konten" class="skip-link">Lewati ke konten</a>

    <header class="site-header">
        <div class="wrap flex flex-wrap items-center justify-between gap-3 py-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.dashboard') }}" class="brand">
                    <img class="brand-mark" src="{{ asset('images/warunghub-logo.png') }}" alt="" width="39" height="44" decoding="async">
                    <span class="wordmark">Warung<span>hub</span> Admin</span>
                </a>
                <a href="{{ route('home') }}" class="meta">Lihat publik</a>
            </div>

            <nav aria-label="Navigasi admin" class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <a href="{{ route('admin.dashboard') }}" class="nav-link" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Ringkasan</a>
                <a href="{{ route('admin.warung.index') }}" class="nav-link" @if(request()->routeIs('admin.warung.*')) aria-current="page" @endif>Warung</a>
                <a href="{{ route('admin.category.index') }}" class="nav-link" @if(request()->routeIs('admin.category.*')) aria-current="page" @endif>Kategori</a>
                <a href="{{ route('admin.location.index') }}" class="nav-link" @if(request()->routeIs('admin.location.*')) aria-current="page" @endif>Lokasi</a>
                <a href="{{ route('admin.analytics.index') }}" class="nav-link" @if(request()->routeIs('admin.analytics.*')) aria-current="page" @endif>Analitik</a>
                <a href="{{ route('admin.activity') }}" class="nav-link" @if(request()->routeIs('admin.activity')) aria-current="page" @endif>Audit</a>
                <button type="button" class="btn btn-ghost theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Aktifkan tema gelap" title="Ganti tema">
                    <svg data-theme-icon="dark" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                    <svg data-theme-icon="light" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                    </svg>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-quiet">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main id="konten" class="wrap py-8">
        @if(session('success'))
            <div class="notice notice-ok mb-5" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="notice notice-bad mb-5" role="alert">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="notice notice-bad mb-5" role="alert">
                <ul class="space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
