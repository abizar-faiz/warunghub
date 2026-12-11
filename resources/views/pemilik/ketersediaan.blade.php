<x-pemilik-layout :title="'Ketersediaan '.$warung->name.' - Warunghub'">
    @php
        $confirmed = $rows->filter(fn ($row) => $row['current'] !== null)->count();
        $available = $rows->filter(fn ($row) => $row['current']?->status === 'tersedia')->count();
        $soldOut = $rows->filter(fn ($row) => $row['current']?->status === 'habis')->count();
        $stale = $rows->count() - $confirmed;
    @endphp

    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Lauk hari ini</p>
            <h1 class="display mt-2 text-3xl">{{ $warung->name }}</h1>
            <p class="meta mt-1">Sekarang {{ $now->format('d M Y H:i') }} zona {{ $warung->timezone }}. Konfirmasi berlaku paling lambat sampai tengah malam lokal.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pemilik.dashboard') }}" class="btn btn-ghost">Kembali</a>
            <a href="{{ route('pemilik.menu.index', $warung) }}" class="btn btn-ghost">Menu</a>
        </div>
    </header>

    @if($rows->isEmpty())
        <div class="panel p-6">
            <p class="lede">Belum ada menu aktif. Tambahkan menu dulu agar bisa mengonfirmasi ketersediaan harian.</p>
            <a href="{{ route('pemilik.menu.index', $warung) }}" class="btn btn-primary mt-4">Kelola menu</a>
        </div>
    @else
        <section class="panel p-4" aria-label="Ringkasan ketersediaan hari ini">
            <div class="grid gap-3 sm:grid-cols-4">
                <div>
                    <p class="card-fact-label">Total menu aktif</p>
                    <p class="money text-xl">{{ $rows->count() }}</p>
                </div>
                <div>
                    <p class="card-fact-label">Tersedia</p>
                    <p class="money text-xl" style="color: var(--ok)">{{ $available }}</p>
                </div>
                <div>
                    <p class="card-fact-label">Habis</p>
                    <p class="money text-xl" style="color: var(--bad)">{{ $soldOut }}</p>
                </div>
                <div>
                    <p class="card-fact-label">Belum diperbarui</p>
                    <p class="money text-xl" style="color: var(--warn)">{{ $stale }}</p>
                </div>
            </div>

            @if($stale > 0)
                <p class="meta mt-3">
                    {{ $stale }} menu belum punya konfirmasi berlaku. Menu tanpa konfirmasi tidak dipakai di rekomendasi budget pengunjung.
                </p>
            @else
                <p class="meta mt-3">Semua menu sudah dikonfirmasi untuk hari ini. Konfirmasi ulang sebelum tengah malam jika ada perubahan.</p>
            @endif
        </section>

        <section class="mt-8">
            <ul class="grid gap-4 md:grid-cols-2">
                @foreach($rows as $row)
                    @php
                        $menu = $row['menu'];
                        $current = $row['current'];
                    @endphp
                    <li class="panel p-4">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="font-extrabold">{{ $menu->name }}</h2>
                            @if($current?->status === 'tersedia')
                                <span class="tag tag-ok">Tersedia sampai {{ $current->valid_until->format('H:i') }}</span>
                            @elseif($current?->status === 'habis')
                                <span class="tag tag-bad">Habis sampai {{ $current->valid_until->format('H:i') }}</span>
                            @else
                                <span class="tag tag-warn">Belum diperbarui</span>
                            @endif
                        </div>

                        <p class="meta mt-1">
                            Rp{{ number_format($menu->price, 0, ',', '.') }}
                            @if($current)
                                &middot; dikonfirmasi {{ $current->confirmed_at->format('H:i') }}
                            @endif
                        </p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('pemilik.availability.store', $warung) }}">
                                @csrf
                                <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                <input type="hidden" name="status" value="tersedia">
                                <button type="submit" class="btn btn-ghost">Tandai tersedia</button>
                            </form>

                            <form method="POST" action="{{ route('pemilik.availability.store', $warung) }}">
                                @csrf
                                <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                <input type="hidden" name="status" value="habis">
                                <button type="submit" class="btn btn-ghost">Tandai habis</button>
                            </form>

                            <details>
                                <summary class="btn btn-quiet btn-block">Atur masa berlaku</summary>
                                <form method="POST" action="{{ route('pemilik.availability.store', $warung) }}" class="mt-3 grid gap-2">
                                    @csrf
                                    <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                    <div>
                                        <label class="field-label" for="status-{{ $menu->id }}">Status</label>
                                        <select class="field" id="status-{{ $menu->id }}" name="status">
                                            <option value="tersedia" @selected($current?->status === 'tersedia')>Tersedia</option>
                                            <option value="habis" @selected($current?->status === 'habis')>Habis</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="field-label" for="until-{{ $menu->id }}">Berlaku sampai</label>
                                        <input class="field" type="datetime-local" id="until-{{ $menu->id }}" name="valid_until"
                                            value="{{ $now->copy()->endOfDay()->format('Y-m-d\TH:i') }}">
                                    </div>
                                    <button type="submit" class="btn btn-primary">Catat konfirmasi</button>
                                </form>
                            </details>
                        </div>

                        <p class="meta mt-2">Mengubah harga di halaman menu tidak memperbarui waktu konfirmasi stok.</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-pemilik-layout>
