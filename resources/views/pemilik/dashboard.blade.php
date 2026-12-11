<x-pemilik-layout title="Warung saya - Warunghub">
    @php
        $isPending = fn ($warung) => $warung->verification_requested_at !== null
            && $warung->status === \App\Models\Warung::STATUS_DRAFT;
    @endphp

    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Area pemilik</p>
            <h1 class="display mt-2 text-3xl">Warung saya</h1>
            <p class="lede mt-2">Lengkapi data warung, lalu ajukan verifikasi. Setelah admin menerbitkan, warung tampil di direktori publik.</p>
        </div>
        <a href="{{ route('pemilik.warung.create') }}" class="btn btn-primary">Tambah warung</a>
    </header>

    @if($rows->isEmpty())
        <div class="panel p-8">
            <h2 class="display text-xl">Belum ada warung terdaftar</h2>
            <p class="lede mt-2">Mulai dengan membuat draf warung, tambahkan menu, lalu ajukan verifikasi ke admin saat data sudah lengkap.</p>
            <a href="{{ route('pemilik.warung.create') }}" class="btn btn-primary mt-4">Buat warung pertama</a>
        </div>
    @else
        <ul class="grid gap-4">
            @foreach($rows as $row)
                @php
                    $warung = $row['warung'];
                    $summary = $row['summary'];
                    $ownerProblems = $row['owner_problems'];
                    $adminProblems = $row['admin_problems'];
                    $total = count($ownerProblems) + count($adminProblems);
                    $ready = $total === 0;
                    $progress = $total === 0 ? 100 : max(0, 100 - (count($ownerProblems) * 10) - (count($adminProblems) * 5));
                @endphp
                <li class="panel p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-lg font-extrabold leading-tight">{{ $warung->name }}</h2>

                        @if($warung->status === 'published')
                            <span class="tag tag-ok">Terbit di publik</span>
                        @elseif($warung->status === 'archived')
                            <span class="tag">Arsip</span>
                        @elseif($isPending($warung))
                            <span class="tag tag-warn">Menunggu verifikasi admin</span>
                        @else
                            <span class="tag tag-warn">Draf</span>
                        @endif
                    </div>

                    <p class="meta mt-1">{{ $warung->address }}</p>

                    <div class="card-facts mt-3">
                        <div>
                            <p class="card-fact-label">Menu aktif</p>
                            <p class="text-sm font-semibold">{{ $warung->menus->where('is_active', true)->count() }} item</p>
                        </div>
                        <div>
                            <p class="card-fact-label">Tersedia hari ini</p>
                            <p class="text-sm font-semibold">{{ $summary['available_count'] }} dari {{ $warung->menus->where('is_active', true)->count() }}</p>
                        </div>
                        <div>
                            <p class="card-fact-label">Delivery</p>
                            <p class="text-sm font-semibold">{{ $warung->delivery_active ? 'Aktif' : 'Nonaktif' }}</p>
                        </div>
                        <div>
                            <p class="card-fact-label">Kesiapan terbit</p>
                            @if($ready)
                                <p class="text-sm font-semibold" style="color: var(--ok)">Lengkap</p>
                            @else
                                <p class="text-sm font-semibold">{{ $progress }}%</p>
                            @endif
                        </div>
                    </div>

                    @if($warung->status === 'published')
                        <p class="meta mt-2">Tampil di publik. Mengubah nama, alamat, wilayah, atau WhatsApp akan mengembalikan warung ke draf untuk verifikasi ulang.</p>
                    @elseif($isPending($warung))
                        <div class="notice notice-warn mt-3" role="status">
                            <p class="font-bold">Pengajuan terkirim {{ $warung->verification_requested_at->format('d M Y, H:i') }}</p>
                            <p class="mt-1">Admin sedang memeriksa. Anda masih bisa menyunting data; pengajuan otomatis diperbarui.</p>
                        </div>
                    @elseif(! $ready)
                        <div class="notice notice-warn mt-3">
                            <p class="font-bold">Belum bisa diajukan ke admin</p>

                            @if(count($ownerProblems) > 0)
                                <p class="meta mt-2">Perbaiki di area pemilik:</p>
                                <ul class="mt-1 space-y-1 text-xs">
                                    @foreach($ownerProblems as $problem)
                                        <li>{{ $problem }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            @if(count($adminProblems) > 0)
                                <p class="meta mt-2">Hanya bisa diperbaiki admin:</p>
                                <ul class="mt-1 space-y-1 text-xs">
                                    @foreach($adminProblems as $problem)
                                        <li>{{ $problem }}</li>
                                    @endforeach
                                </ul>
                                <p class="meta mt-1">Hubungi admin untuk melengkapi aturan cakupan antar dan tarif.</p>
                            @endif
                        </div>
                    @endif

                    <div class="card-actions">
                        <a href="{{ route('pemilik.menu.index', $warung) }}" class="btn btn-primary">Kelola menu</a>
                        <a href="{{ route('pemilik.availability.index', $warung) }}" class="btn btn-ghost">Ketersediaan</a>
                        <a href="{{ route('pemilik.warung.edit', $warung) }}" class="btn btn-ghost">Profil warung</a>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1">
                        @if($warung->status === 'published')
                            <a href="{{ route('warung.show', $warung->slug) }}" class="btn btn-quiet">Lihat halaman publik</a>
                        @elseif($isPending($warung))
                            <span class="meta">Tidak perlu mengajukan ulang.</span>
                        @elseif($ready)
                            <form method="POST" action="{{ route('pemilik.warung.verify', $warung) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary">Ajukan verifikasi ke admin</button>
                            </form>
                        @else
                            <span class="meta">Tombol ajukan verifikasi muncul setelah data lengkap.</span>
                        @endif

                        <form method="POST" action="{{ route('pemilik.warung.delivery', $warung) }}">
                            @csrf
                            <input type="hidden" name="delivery_active" value="{{ $warung->delivery_active ? 0 : 1 }}">
                            <button type="submit" class="btn btn-quiet">{{ $warung->delivery_active ? 'Nonaktifkan delivery' : 'Aktifkan delivery' }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <section class="panel p-5 mt-8">
        <h2 class="display text-xl">Pembagian tugas</h2>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div>
                <p class="eyebrow">Anda kelola</p>
                <ul class="mt-2 space-y-1 text-sm" style="color: var(--ink-soft)">
                    <li>Profil, alamat, wilayah, dan WhatsApp warung</li>
                    <li>Menu, harga, porsi, dan kombinasi makan</li>
                    <li>Konfirmasi ketersediaan harian</li>
                    <li>Mengajukan verifikasi ke admin</li>
                </ul>
            </div>
            <div>
                <p class="eyebrow">Admin kelola</p>
                <ul class="mt-2 space-y-1 text-sm" style="color: var(--ink-soft)">
                    <li>Aturan cakupan antar dan tarif</li>
                    <li>Verifikasi wilayah dan 30 hari tarif</li>
                    <li>Penerbitan warung ke direktori publik</li>
                    <li>Arsip dan penghapusan warung</li>
                </ul>
            </div>
        </div>
    </section>
</x-pemilik-layout>
