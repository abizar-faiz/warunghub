<x-admin-layout :title="'Ketersediaan '.$warung->name.' - Admin Warunghub'">
    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Lauk hari ini</p>
            <h1 class="display mt-2 text-3xl">{{ $warung->name }}</h1>
            <p class="meta mt-1">Sekarang {{ $now->format('d M Y H:i') }} zona {{ $warung->timezone }}. Masa berlaku maksimal sampai tengah malam lokal.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.menu.index', $warung) }}" class="btn btn-ghost">Menu</a>
            <a href="{{ route('admin.coverage.index', $warung) }}" class="btn btn-ghost">Cakupan</a>
        </div>
    </header>

    <section class="panel p-5">
        <h2 class="display text-xl pb-3">Konfirmasi massal</h2>
        <form method="POST" action="{{ route('admin.availability.bulk') }}" class="grid gap-3 sm:grid-cols-[1fr_10rem_12rem_auto]">
            @csrf
            <fieldset>
                <legend class="field-label">Menu yang benar-benar diperiksa</legend>
                <div class="grid max-h-56 gap-1 overflow-y-auto sm:grid-cols-2">
                    @foreach($rows as $row)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="menu_ids[]" value="{{ $row['menu']->id }}">
                            {{ $row['menu']->name }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label class="field-label" for="bulk-status">Status</label>
                <select class="field" id="bulk-status" name="status">
                    <option value="tersedia">Tersedia</option>
                    <option value="habis">Habis</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="bulk-until">Berlaku sampai</label>
                <input class="field" type="datetime-local" id="bulk-until" name="valid_until" value="{{ $now->copy()->endOfDay()->format('Y-m-d\TH:i') }}">
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary">Konfirmasi massal</button>
            </div>
        </form>
    </section>

    <section class="mt-8">
        <h2 class="display text-2xl pb-3">Status per menu</h2>
        <ul class="card-grid fixed-2">
            @foreach($rows as $row)
                @php $menu = $row['menu']; $current = $row['current']; @endphp
                <li>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h3 class="font-extrabold">{{ $menu->name }}</h3>
                        @if($current?->status === 'tersedia')
                            <span class="tag tag-ok">Tersedia sampai {{ $current->valid_until->format('H:i') }}</span>
                        @elseif($current?->status === 'habis')
                            <span class="tag tag-bad">Habis sampai {{ $current->valid_until->format('H:i') }}</span>
                        @else
                            <span class="tag tag-warn">Belum diperbarui</span>
                        @endif
                    </div>

                    <p class="meta mt-1">Harga Rp{{ number_format($menu->price, 0, ',', '.') }}. Perubahan harga tidak memperbarui waktu konfirmasi.</p>

                    <form method="POST" action="{{ route('admin.availability.store') }}" class="mt-3 grid gap-2 sm:grid-cols-[8rem_12rem_auto]">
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
                            <input class="field" type="datetime-local" id="until-{{ $menu->id }}" name="valid_until" value="{{ $now->copy()->endOfDay()->format('Y-m-d\TH:i') }}">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="btn btn-ghost">Catat</button>
                        </div>
                    </form>

                    @if($row['history']->isNotEmpty())
                        <details class="mt-3">
                            <summary class="meta">Riwayat konfirmasi</summary>
                            <ul class="mt-2 space-y-1">
                                @foreach($row['history'] as $record)
                                    <li class="meta">
                                        {{ ucfirst($record->status) }}, {{ $record->valid_from->format('d M H:i') }} sampai {{ $record->valid_until->format('d M H:i') }}
                                        @if($record->source) oleh {{ $record->source }} @endif
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
</x-admin-layout>
