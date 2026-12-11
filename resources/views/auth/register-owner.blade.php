<x-public-layout title="Daftar pemilik warung - Warunghub">
    <section class="wrap grid gap-10 py-12 lg:grid-cols-[1fr_26rem] lg:items-start">
        <div>
            <p class="eyebrow">Daftar pemilik warung</p>
            <h1 class="display mt-3 text-4xl">Bawa warungmu ke Warunghub.</h1>
            <p class="lede mt-4">
                Buat akun pemilik untuk mengelola profil warung, menu, dan status ketersediaan harian. Setelah data lengkap, admin memverifikasi sebelum warung tampil di direktori publik.
            </p>
            <ul class="mt-5 space-y-2 text-sm" style="color: var(--ink-soft)">
                <li>Menu dan harga Anda dikelola sendiri, tanpa komisi aplikasi.</li>
                <li>Pemesanan tetap lewat WhatsApp warung Anda.</li>
                <li>Publikasi dilakukan admin setelah cakupan antar dan jadwal terverifikasi.</li>
            </ul>
            <a href="{{ route('login') }}" class="btn btn-ghost mt-6">Sudah punya akun? Masuk</a>
        </div>

        <form method="POST" action="{{ route('register') }}" class="panel grid gap-4 p-5">
            @csrf

            <div>
                <label class="field-label" for="name">Nama Anda</label>
                <input class="field" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                @error('name')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="field-label" for="email">Email</label>
                <input class="field" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username">
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="field-label" for="password">Kata sandi</label>
                <input class="field" id="password" name="password" type="password" required autocomplete="new-password">
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="field-label" for="password_confirmation">Ulangi kata sandi</label>
                <input class="field" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>

            <p class="meta">Minimal 8 karakter. Data Anda hanya dipakai untuk mengelola warung.</p>

            <button type="submit" class="btn btn-primary" data-loading-label="Mendaftar...">Daftar sebagai pemilik warung</button>
        </form>
    </section>
</x-public-layout>
