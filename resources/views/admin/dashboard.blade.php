<x-admin-layout title="Ringkasan admin - Warunghub">
    <header class="pb-6">
        <p class="eyebrow">Dashboard administrator</p>
        <h1 class="display mt-2 text-3xl">Ringkasan operasional hari ini</h1>
        <p class="lede mt-2">Angka dihitung dari data warung, menu, dan aturan delivery yang tersimpan. Tidak ada data transaksi karena aplikasi tidak mencatatnya.</p>
    </header>

    <section aria-label="Ringkasan angka">
        <ul class="card-grid fixed-2">
            <li>
                <p class="eyebrow">Warung terbit</p>
                <p class="money mt-2 text-3xl">{{ $stats['published'] }}</p>
                <a href="{{ route('admin.warung.index', ['status' => 'published']) }}" class="btn btn-quiet mt-2">Buka daftar terbit</a>
            </li>
            <li>
                <p class="eyebrow">Draf dan belum terbit</p>
                <p class="money mt-2 text-3xl">{{ $stats['draft'] }}</p>
                <a href="{{ route('admin.warung.index', ['status' => 'draft']) }}" class="btn btn-quiet mt-2">Buka daftar draf</a>
            </li>
            <li>
                <p class="eyebrow">Arsip</p>
                <p class="money mt-2 text-3xl">{{ $stats['archived'] }}</p>
                <a href="{{ route('admin.warung.index', ['status' => 'archived']) }}" class="btn btn-quiet mt-2">Buka daftar arsip</a>
            </li>
            <li>
                <p class="eyebrow">Aturan tarif perlu verifikasi</p>
                <p class="money mt-2 text-3xl">{{ $stats['rules_unverified'] }}</p>
                <p class="meta mt-2">Aturan lebih dari 30 hari atau belum diverifikasi</p>
            </li>
        </ul>
    </section>

    <section class="mt-8">
        <h2 class="display text-2xl pb-3">Ketersediaan menu harian</h2>
        <ul class="card-grid fixed-2">
            <li>
                <p class="eyebrow">Menu aktif</p>
                <p class="money mt-2 text-2xl">{{ $stats['menu_active'] }}</p>
            </li>
            <li>
                <p class="eyebrow">Habis hari ini</p>
                <p class="money mt-2 text-2xl">{{ $stats['menu_sold_out'] }}</p>
                <p class="meta mt-1">Data terpisah dari kedaluwarsa</p>
            </li>
            <li>
                <p class="eyebrow">Belum diperbarui</p>
                <p class="money mt-2 text-2xl">{{ $stats['menu_stale'] }}</p>
                <p class="meta mt-1">Belum ada konfirmasi yang berlaku saat ini</p>
            </li>
        </ul>
    </section>

    <section class="mt-8">
        <div class="flex flex-wrap items-baseline justify-between gap-3 pb-3">
            <h2 class="display text-2xl">Warung dan menu yang perlu perhatian</h2>
            <a href="{{ route('admin.warung.index') }}" class="btn btn-ghost">Kelola semua warung</a>
        </div>

        @if($warungs->isEmpty())
            <div class="panel p-6">
                <p class="lede">Belum ada warung. Tambahkan draf pertama dari menu Warung.</p>
            </div>
        @else
            <ul class="card-grid fixed-2">
                @foreach($warungs as $warung)
                    @php
                        $stale = $warung->menus->filter(function ($menu) use ($now) {
                            return $menu->is_active && ! $menu->availabilities->first(fn ($record) => $record->isCurrentAt($now));
                        })->count();
                        $soldOut = $warung->menus->filter(function ($menu) use ($now) {
                            $record = $menu->availabilities->first(fn ($row) => $row->isCurrentAt($now));
                            return $menu->is_active && $record && $record->status === 'habis';
                        })->count();
                    @endphp
                    <li>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 class="font-extrabold">{{ $warung->name }}</h3>
                            @if($warung->status === 'published')
                                <span class="tag tag-ok">Terbit</span>
                            @elseif($warung->status === 'archived')
                                <span class="tag">Arsip</span>
                            @else
                                <span class="tag tag-warn">Draf</span>
                            @endif
                        </div>

                        <dl class="mt-3">
                            <div class="data-row">
                                <dt>Menu aktif</dt>
                                <dd>{{ $warung->menus->where('is_active', true)->count() }}</dd>
                            </div>
                            <div class="data-row">
                                <dt>Menu belum diperbarui</dt>
                                <dd>{{ $stale }}</dd>
                            </div>
                            <div class="data-row">
                                <dt>Menu habis</dt>
                                <dd>{{ $soldOut }}</dd>
                            </div>
                            <div class="data-row">
                                <dt>Delivery</dt>
                                <dd>{{ $warung->delivery_active ? 'Aktif' : 'Nonaktif' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ route('admin.warung.edit', $warung) }}" class="btn btn-ghost">Kelola warung</a>
                            <a href="{{ route('admin.menu.index', $warung) }}" class="btn btn-ghost">Menu</a>
                            <a href="{{ route('admin.availability.index', $warung) }}" class="btn btn-ghost">Ketersediaan</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-admin-layout>
