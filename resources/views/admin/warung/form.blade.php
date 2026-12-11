<x-admin-layout :title="($warung->exists ? 'Kelola '.$warung->name : 'Warung baru').' - Admin Warunghub'">
    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">{{ $warung->exists ? 'Kelola warung' : 'Warung baru' }}</p>
            <h1 class="display mt-2 text-3xl">{{ $warung->exists ? $warung->name : 'Tambah draf warung' }}</h1>
            @if($warung->exists)
                <p class="meta mt-1">Slug {{ $warung->slug }}, versi data {{ $warung->version }}</p>
            @endif
        </div>
        <a href="{{ route('admin.warung.index') }}" class="btn btn-ghost">Kembali ke daftar</a>
    </header>

    @if($warung->exists)
        <section class="panel p-4 mb-6" aria-label="Status publikasi">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @if($warung->status === 'published')
                        <span class="tag tag-ok">Terbit</span>
                    @elseif($warung->status === 'archived')
                        <span class="tag">Arsip</span>
                    @else
                        <span class="tag tag-warn">Draf</span>
                    @endif
                    <span class="tag">{{ $warung->delivery_active ? 'Delivery aktif' : 'Delivery nonaktif' }}</span>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if($warung->status !== 'published')
                        <form method="POST" action="{{ route('admin.warung.publish', $warung) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">Terbitkan</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.warung.draft', $warung) }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost">Kembalikan ke draf</button>
                        </form>
                    @endif

                    @if($warung->status === 'archived')
                        <form method="POST" action="{{ route('admin.warung.restore', $warung) }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost">Pulihkan ke draf</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.warung.archive', $warung) }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost">Arsipkan</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.warung.delivery', $warung) }}">
                        @csrf
                        <input type="hidden" name="delivery_active" value="{{ $warung->delivery_active ? 0 : 1 }}">
                        <button type="submit" class="btn btn-ghost">{{ $warung->delivery_active ? 'Nonaktifkan delivery' : 'Aktifkan delivery' }}</button>
                    </form>
                </div>
            </div>

            @if(! empty($problems))
                <div class="notice notice-warn mt-4" role="status">
                    <p class="font-bold">Belum memenuhi syarat terbit:</p>
                    <ul class="mt-1 space-y-1">
                        @foreach($problems as $problem)
                            <li>{{ $problem }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    <form method="POST" action="{{ $warung->exists ? route('admin.warung.update', $warung) : route('admin.warung.store') }}" class="space-y-6">
        @csrf
        @if($warung->exists)
            @method('PUT')
            <input type="hidden" name="version" value="{{ $warung->version }}">
        @endif

        <section class="panel p-5">
            <h2 class="display text-xl pb-3">Profil warung</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="field-label" for="name">Nama warung</label>
                    <input class="field" id="name" name="name" value="{{ old('name', $warung->name) }}" required maxlength="255">
                </div>

                <div class="sm:col-span-2">
                    <label class="field-label" for="description">Deskripsi</label>
                    <textarea class="field" id="description" name="description" rows="3">{{ old('description', $warung->description) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="field-label" for="address">Alamat fisik</label>
                    <textarea class="field" id="address" name="address" rows="2" required>{{ old('address', $warung->address) }}</textarea>
                </div>

                <div>
                    <label class="field-label" for="location_id">Wilayah</label>
                    <select class="field" id="location_id" name="location_id" required>
                        <option value="">Pilih wilayah</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('location_id', $warung->location_id) === (string) $location->id)>
                                {{ ucfirst($location->type) }} - {{ $location->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="field-label" for="timezone">Zona waktu</label>
                    <input class="field" id="timezone" name="timezone" value="{{ old('timezone', $warung->timezone ?? 'Asia/Jakarta') }}" required>
                </div>

                <div>
                    <label class="field-label" for="whatsapp">Nomor WhatsApp</label>
                    <input class="field" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $warung->whatsapp) }}" required inputmode="tel">
                    <p class="meta mt-1">Nomor 08 dinormalisasi ke 628 untuk tautan WhatsApp.</p>
                </div>

                <div>
                    <label class="field-label" for="photo">Foto warung (JPG, PNG, WebP, maksimal 2 MB)</label>
                    <input class="field" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                    @if($warung->photo)
                        <p class="meta mt-1">Foto saat ini: {{ $warung->photo }}</p>
                    @endif
                </div>

                <div class="flex flex-col gap-2">
                    <label class="flex items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="delivery_active" value="1" @checked(old('delivery_active', $warung->delivery_active))>
                        Delivery aktif
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <label class="field-label" for="categories">Kategori</label>
                    <div class="grid gap-1 sm:grid-cols-3">
                        @foreach($categories as $category)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                                    @checked(in_array($category->id, old('categories', $warung->exists ? $warung->categories->pluck('id')->all() : [])))>
                                {{ $category->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="panel p-5">
            <h2 class="display text-xl">Jadwal operasional</h2>
            <p class="meta pb-3">Isi jam buka dan tutup. Tandai 24 jam atau tutup bila berlaku. Rentang buka inklusif, tutup eksklusif.</p>

            <div class="grid gap-3">
                @foreach(\App\Models\OperatingHour::DAYS as $day => $label)
                    @php
                        $hour = $warung->exists ? $warung->operatingHours->firstWhere('day', $day) : null;
                    @endphp
                    <div class="grid items-center gap-2 sm:grid-cols-[8rem_1fr_1fr_auto_auto]">
                        <p class="text-sm font-bold">{{ $label }}</p>
                        <div>
                            <label class="field-label" for="hours-{{ $day }}-open">Buka</label>
                            <input class="field" type="time" id="hours-{{ $day }}-open" name="hours[{{ $day }}][open_time]"
                                value="{{ old('hours.'.$day.'.open_time', $hour?->open_time ? substr($hour->open_time, 0, 5) : '') }}">
                        </div>
                        <div>
                            <label class="field-label" for="hours-{{ $day }}-close">Tutup</label>
                            <input class="field" type="time" id="hours-{{ $day }}-close" name="hours[{{ $day }}][close_time]"
                                value="{{ old('hours.'.$day.'.close_time', $hour?->close_time ? substr($hour->close_time, 0, 5) : '') }}">
                        </div>
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" name="hours[{{ $day }}][is_24h]" value="1" @checked(old('hours.'.$day.'.is_24h', $hour?->is_24h))>
                            24 jam
                        </label>
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" name="hours[{{ $day }}][is_closed]" value="1" @checked(old('hours.'.$day.'.is_closed', $hour?->is_closed))>
                            Tutup
                        </label>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="panel p-5">
            <h2 class="display text-xl">Pengecualian tutup</h2>
            <p class="meta pb-3">Pengecualian tanggal tertentu mengalahkan jadwal mingguan.</p>

            @php
                $exceptions = old('exceptions', $warung->exists ? $warung->scheduleExceptions->whereNull('delivery_rule_id')->map(fn ($row) => [
                    'date' => $row->date?->format('Y-m-d'),
                    'is_closed' => $row->is_closed,
                    'open_time' => $row->open_time,
                    'close_time' => $row->close_time,
                    'note' => $row->note,
                ])->values()->all() : []);
                while (count($exceptions) < 3) {
                    $exceptions[] = ['date' => '', 'is_closed' => true, 'open_time' => '', 'close_time' => '', 'note' => ''];
                }
            @endphp

            @foreach($exceptions as $index => $exception)
                <div class="grid gap-2 py-2 sm:grid-cols-[10rem_auto_1fr_1fr_1fr]">
                    <div>
                        <label class="field-label" for="exception-{{ $index }}-date">Tanggal</label>
                        <input class="field" type="date" id="exception-{{ $index }}-date" name="exceptions[{{ $index }}][date]" value="{{ $exception['date'] ?? '' }}">
                    </div>
                    <label class="flex items-end gap-2 pb-2 text-xs">
                        <input type="checkbox" name="exceptions[{{ $index }}][is_closed]" value="1" @checked($exception['is_closed'] ?? true)>
                        Tutup
                    </label>
                    <div>
                        <label class="field-label" for="exception-{{ $index }}-open">Buka pengganti</label>
                        <input class="field" type="time" id="exception-{{ $index }}-open" name="exceptions[{{ $index }}][open_time]" value="{{ $exception['open_time'] ? substr($exception['open_time'], 0, 5) : '' }}">
                    </div>
                    <div>
                        <label class="field-label" for="exception-{{ $index }}-close">Tutup pengganti</label>
                        <input class="field" type="time" id="exception-{{ $index }}-close" name="exceptions[{{ $index }}][close_time]" value="{{ $exception['close_time'] ? substr($exception['close_time'], 0, 5) : '' }}">
                    </div>
                    <div>
                        <label class="field-label" for="exception-{{ $index }}-note">Catatan</label>
                        <input class="field" id="exception-{{ $index }}-note" name="exceptions[{{ $index }}][note]" value="{{ $exception['note'] ?? '' }}">
                    </div>
                </div>
            @endforeach
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn btn-primary">{{ $warung->exists ? 'Simpan perubahan' : 'Buat draf warung' }}</button>
            @if($warung->exists)
                <a href="{{ route('admin.menu.index', $warung) }}" class="btn btn-ghost">Kelola menu</a>
                <a href="{{ route('admin.coverage.index', $warung) }}" class="btn btn-ghost">Kelola cakupan</a>
                <a href="{{ route('admin.availability.index', $warung) }}" class="btn btn-ghost">Ketersediaan harian</a>
            @endif
        </div>
    </form>

    @if($warung->exists && $warung->status === 'archived')
        <section class="panel p-5 mt-6" aria-label="Hapus permanen">
            <h2 class="display text-xl">Hapus permanen warung arsip</h2>
            <p class="lede mt-2">Penghapusan menghapus menu, kombinasi, aturan delivery, jadwal, dan foto terkait. Log audit tetap dipertahankan tanpa isi kontak.</p>
            <form method="POST" action="{{ route('admin.warung.destroy', $warung) }}" class="mt-3 flex flex-wrap items-end gap-2">
                @csrf
                @method('DELETE')
                <div>
                    <label class="field-label" for="confirm_name">Tulis ulang nama warung untuk konfirmasi</label>
                    <input class="field" id="confirm_name" name="confirm_name" autocomplete="off">
                </div>
                <button type="submit" class="btn btn-primary">Hapus permanen</button>
            </form>
        </section>
    @endif
</x-admin-layout>
