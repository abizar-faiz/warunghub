<x-public-layout title="Login Pemilik Warung - Warunghub">
    <section class="wrap grid gap-10 py-12 lg:grid-cols-[1fr_24rem] lg:items-start">
        <div>
            <p class="eyebrow">Akses internal</p>
            <h1 class="display mt-3 text-4xl">Login pemilik warung.</h1>
            <p class="lede mt-4">
                Akun pemilik warung dan admin disediakan internal untuk mengelola profil warung, menu, cakupan antar, dan konfirmasi ketersediaan harian. Pendaftaran publik tidak tersedia pada versi ini.
            </p>
            <a href="{{ route('home') }}" class="btn btn-ghost mt-6">Kembali ke direktori</a>
        </div>

        <form method="POST" action="{{ route('login') }}" class="panel grid gap-4 p-5">
            @csrf

            @if(session('status'))
                <p class="notice notice-ok" role="status">{{ session('status') }}</p>
            @endif

            <div>
                <label class="field-label" for="email">Email</label>
                <input class="field" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="field-label" for="password">Kata sandi</label>
                <input class="field" id="password" name="password" type="password" required autocomplete="current-password">
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" id="remember_me" name="remember">
                Ingat sesi ini
            </label>

            <button type="submit" class="btn btn-primary" data-loading-label="Masuk...">Masuk</button>
        </form>
    </section>
</x-public-layout>
