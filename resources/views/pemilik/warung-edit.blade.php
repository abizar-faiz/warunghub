<x-pemilik-layout :title="'Kelola '.$warung->name.' - Warunghub'">
    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Profil warung</p>
            <h1 class="display mt-2 text-3xl">{{ $warung->name }}</h1>
            <p class="meta mt-1">{{ $warung->slug }} &middot; versi data {{ $warung->version }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pemilik.dashboard') }}" class="btn btn-ghost">Kembali</a>
            <a href="{{ route('pemilik.menu.index', $warung) }}" class="btn btn-ghost">Kelola menu</a>
            <a href="{{ route('pemilik.availability.index', $warung) }}" class="btn btn-ghost">Ketersediaan</a>
        </div>
    </header>

    @if(! empty($problems))
        <div class="notice notice-warn mb-5">
            <p class="font-bold">Belum memenuhi syarat terbit ({{ count($problems) }} hal)</p>
            <ul class="mt-1 space-y-1 text-sm">
                @foreach($problems as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
            <p class="meta mt-2">Syarat bertanda cakupan antar dan tarif hanya bisa dilengkapi admin.</p>
        </div>
    @endif

    <nav aria-label="Bagian form" class="mb-5 flex flex-wrap gap-2">
        <a href="#profil" class="chip">Profil</a>
        <a href="#jadwal" class="chip">Jadwal operasional</a>
        <a href="#simpan" class="chip is-active">Simpan perubahan</a>
    </nav>

    <form method="POST" action="{{ route('pemilik.warung.update', $warung) }}" class="grid gap-6">
        @csrf
        @method('PUT')

        <section class="panel p-5" id="profil">
            <h2 class="display text-xl pb-3">Profil</h2>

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
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('location_id', $warung->location_id) === (string) $location->id)>
                                {{ ucfirst($location->type) }} {{ $location->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="field-label" for="whatsapp">Nomor WhatsApp</label>
                    <input class="field" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $warung->whatsapp) }}" required inputmode="tel">
                </div>

                <div class="sm:col-span-2">
                    <label class="field-label" for="photo">Foto (JPG, PNG, WebP, maksimal 2 MB)</label>
                    <input class="field" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                    @if($warung->photo)
                        <p class="meta mt-1">Foto saat ini: {{ $warung->photo }}</p>
                    @endif
                </div>

                <div class="sm:col-span-2">
                    <span class="field-label">Kategori</span>
                    <div class="grid gap-1 sm:grid-cols-3">
                        @foreach($categories as $category)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                                    @checked(in_array($category->id, old('categories', $warung->categories->pluck('id')->all())))>
                                {{ $category->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <p class="meta mt-3">Mengubah nama, alamat, wilayah, atau WhatsApp pada warung terbit akan mengembalikannya ke draf untuk verifikasi ulang.</p>
        </section>

        <section class="panel p-5" id="jadwal">
            <h2 class="display text-xl">Jadwal operasional</h2>
            <p class="meta pb-3">Rentang buka inklusif, tutup eksklusif. Tandai 24 jam atau tutup bila berlaku.</p>

            <div class="grid gap-3">
                @foreach(\App\Models\OperatingHour::DAYS as $day => $label)
                    @php $hour = $warung->operatingHours->firstWhere('day', $day); @endphp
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

        <div class="flex flex-wrap items-center gap-3" id="simpan">
            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            <span class="meta">Perubahan langsung tersimpan ke draf. Publikasi tetap menunggu admin.</span>
        </div>
    </form>

    <section class="panel p-5 mt-6">
        <h2 class="display text-xl">Butuh bantuan admin?</h2>
        <p class="lede mt-2">
            Aturan cakupan antar, ongkir, verifikasi wilayah, dan publikasi dikelola admin. Ajukan verifikasi dari dashboard setelah profil, menu, dan kombinasi makan lengkap.
        </p>
    </section>
</x-pemilik-layout>
