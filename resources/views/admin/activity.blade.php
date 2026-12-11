<x-admin-layout title="Audit - Admin Warunghub">
    <header class="pb-6">
        <p class="eyebrow">Log audit</p>
        <h1 class="display mt-2 text-3xl">Aktivitas admin</h1>
        <p class="lede mt-2">Perubahan penting mencatat pelaku dan waktu. Log tidak memuat password atau isi pesan WhatsApp.</p>
    </header>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <caption class="sr-only">Log audit perubahan data</caption>
            <thead>
                <tr class="rule text-left">
                    <th class="py-3 pr-3 font-bold">Waktu</th>
                    <th class="py-3 pr-3 font-bold">Pelaku</th>
                    <th class="py-3 pr-3 font-bold">Aksi</th>
                    <th class="py-3 pr-3 font-bold">Entitas</th>
                    <th class="py-3 font-bold">Versi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr class="rule">
                        <td class="py-2 pr-3">{{ $log->created_at->format('d M Y H:i') }}</td>
                        <td class="py-2 pr-3">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="py-2 pr-3 font-semibold">{{ $log->action }}</td>
                        <td class="py-2 pr-3">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                        <td class="py-2">{{ $log->version ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-6">
                            <p class="lede">Belum ada aktivitas tercatat.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <nav aria-label="Navigasi halaman" class="mt-6 flex items-center justify-between gap-3">
            @if($logs->onFirstPage())
                <span class="btn btn-ghost" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $logs->previousPageUrl() }}" class="btn btn-ghost" rel="prev">Sebelumnya</a>
            @endif
            <p class="meta">Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}</p>
            @if($logs->hasMorePages())
                <a href="{{ $logs->nextPageUrl() }}" class="btn btn-ghost" rel="next">Berikutnya</a>
            @else
                <span class="btn btn-ghost" aria-disabled="true">Berikutnya</span>
            @endif
        </nav>
    @endif
</x-admin-layout>
