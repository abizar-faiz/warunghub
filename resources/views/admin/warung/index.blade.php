<x-admin-layout title="Daftar warung - Warunghub">
    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Data warung</p>
            <h1 class="display mt-2 text-3xl">Semua warung</h1>
        </div>
        <a href="{{ route('admin.warung.create') }}" class="btn btn-primary">Tambah warung</a>
    </header>

    <form method="GET" action="{{ route('admin.warung.index') }}" class="panel p-4" aria-label="Pencarian warung">
        <div class="grid gap-3 sm:grid-cols-[1fr_14rem_auto]">
            <div>
                <label class="field-label" for="search">Cari nama warung</label>
                <input class="field" type="search" id="search" name="search" value="{{ $search }}">
            </div>
            <div>
                <label class="field-label" for="status">Status</label>
                <select class="field" id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="draft" @selected($status === 'draft')>Draf</option>
                    <option value="published" @selected($status === 'published')>Terbit</option>
                    <option value="archived" @selected($status === 'archived')>Arsip</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
        </div>
    </form>

    <div class="mt-6 overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <caption class="sr-only">Daftar warung dengan status, menu aktif, dan tindakan</caption>
            <thead>
                <tr class="rule text-left">
                    <th class="py-3 pr-3 font-bold">Warung</th>
                    <th class="py-3 pr-3 font-bold">Wilayah</th>
                    <th class="py-3 pr-3 font-bold">Menu aktif</th>
                    <th class="py-3 pr-3 font-bold">Delivery</th>
                    <th class="py-3 pr-3 font-bold">Status</th>
                    <th class="py-3 font-bold">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($warungs as $warung)
                    <tr class="rule align-top">
                        <td class="py-3 pr-3">
                            <p class="font-bold">{{ $warung->name }}</p>
                            <p class="meta">{{ $warung->whatsapp }}</p>
                            @if($warung->verification_requested_at && $warung->status !== 'published')
                                <p class="meta" style="color: var(--warn)">Diajukan {{ $warung->verification_requested_at->format('d M H:i') }}</p>
                            @endif
                        </td>
                        <td class="py-3 pr-3">{{ $warung->location?->name ?? 'Belum diisi' }}</td>
                        <td class="py-3 pr-3">{{ $warung->menus->where('is_active', true)->count() }}</td>
                        <td class="py-3 pr-3">{{ $warung->delivery_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="py-3 pr-3">
                            @if($warung->status === 'published')
                                <span class="tag tag-ok">Terbit</span>
                            @elseif($warung->status === 'archived')
                                <span class="tag">Arsip</span>
                            @elseif($warung->verification_requested_at)
                                <span class="tag tag-warn">Menunggu verifikasi</span>
                            @else
                                <span class="tag tag-warn">Draf</span>
                            @endif
                        </td>
                        <td class="py-3">
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('admin.warung.edit', $warung) }}" class="btn btn-ghost">Kelola</a>
                                <a href="{{ route('admin.coverage.index', $warung) }}" class="btn btn-ghost">Cakupan</a>
                                <a href="{{ route('admin.availability.index', $warung) }}" class="btn btn-ghost">Ketersediaan</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-6">
                            <p class="lede">Tidak ada warung dengan filter ini.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($warungs->hasPages())
        <nav aria-label="Navigasi halaman" class="mt-6 flex items-center justify-between gap-3">
            @if($warungs->onFirstPage())
                <span class="btn btn-ghost" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $warungs->previousPageUrl() }}" class="btn btn-ghost" rel="prev">Sebelumnya</a>
            @endif
            <p class="meta">Halaman {{ $warungs->currentPage() }} dari {{ $warungs->lastPage() }}</p>
            @if($warungs->hasMorePages())
                <a href="{{ $warungs->nextPageUrl() }}" class="btn btn-ghost" rel="next">Berikutnya</a>
            @else
                <span class="btn btn-ghost" aria-disabled="true">Berikutnya</span>
            @endif
        </nav>
    @endif
</x-admin-layout>
