<x-admin-layout :title="'Cakupan '.$warung->name.' - Admin Warunghub'">
    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Cakupan dan tarif</p>
            <h1 class="display mt-2 text-3xl">{{ $warung->name }}</h1>
            <p class="meta mt-1">Prioritas aturan: titik tujuan, lalu kelurahan, kecamatan, kota/kabupaten. Verifikasi berlaku 30 hari.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.warung.edit', $warung) }}" class="btn btn-ghost">Profil warung</a>
            <a href="{{ route('admin.menu.index', $warung) }}" class="btn btn-ghost">Menu</a>
        </div>
    </header>

    <section class="panel p-5">
        <h2 class="display text-xl pb-3">Uji kecocokan sebelum terbit</h2>
        <form method="POST" action="{{ route('admin.coverage.test', $warung) }}" class="grid gap-3 sm:grid-cols-5">
            @csrf
            <div>
                <label class="field-label" for="test-budget">Budget</label>
                <input class="field" type="number" id="test-budget" name="budget" value="20000" min="1">
            </div>
            <div>
                <label class="field-label" for="test-people">Orang</label>
                <input class="field" type="number" id="test-people" name="people" value="1" min="1" max="10">
            </div>
            <div>
                <label class="field-label" for="test-destination">Titik tujuan</label>
                <select class="field" id="test-destination" name="destination_id">
                    <option value="">Semua</option>
                    @foreach($destinations as $destination)
                        <option value="{{ $destination->id }}">{{ $destination->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="test-time">Waktu</label>
                <input class="field" type="time" id="test-time" name="waktu" value="{{ now($warung->timezone)->addHour()->format('H:i') }}">
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary">Uji kecocokan</button>
            </div>
        </form>
    </section>

    <section class="mt-8">
        <h2 class="display text-2xl pb-3">Tambah aturan cakupan</h2>
        <form method="POST" action="{{ route('admin.coverage.store', $warung) }}" class="panel p-5 grid gap-3 sm:grid-cols-2">
            @csrf
            <div>
                <label class="field-label" for="target-type">Tingkat aturan</label>
                <select class="field" id="target-type" name="target_type" required>
                    <option value="destination">Titik tujuan</option>
                    <option value="location">Wilayah</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="rule-destination">Titik tujuan</label>
                <select class="field" id="rule-destination" name="destination_id">
                    <option value="">Pilih titik</option>
                    @foreach($destinations as $destination)
                        <option value="{{ $destination->id }}">{{ $destination->name }} ({{ $destination->location->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="rule-location">Wilayah</label>
                <select class="field" id="rule-location" name="location_id">
                    <option value="">Pilih wilayah</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}">{{ ucfirst($location->type) }} - {{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="rule-delivery-type">Jenis delivery</label>
                <select class="field" id="rule-delivery-type" name="delivery_type" required>
                    <option value="mandiri">Kurir warung</option>
                    <option value="pihak_ketiga">Pihak ketiga</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="rule-served">Status layanan</label>
                <select class="field" id="rule-served" name="is_served">
                    <option value="1">Dilayani</option>
                    <option value="0">Tidak dilayani</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="rule-min">Minimum subtotal (Rp)</label>
                <input class="field" type="number" id="rule-min" name="minimum_subtotal" value="0" min="0">
            </div>
            <div>
                <label class="field-label" for="rule-fee-type">Tipe ongkir</label>
                <select class="field" id="rule-fee-type" name="delivery_fee_type" required>
                    <option value="free">Gratis</option>
                    <option value="fixed">Tetap</option>
                    <option value="confirm">Perlu konfirmasi</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="rule-fee">Nominal ongkir (Rp)</label>
                <input class="field" type="number" id="rule-fee" name="delivery_fee" value="0" min="0">
            </div>
            <div>
                <label class="field-label" for="rule-packaging">Kemasan per orang (Rp)</label>
                <input class="field" type="number" id="rule-packaging" name="packaging_fee_per_person" value="0" min="0">
                <label class="mt-1 flex items-center gap-2 text-xs">
                    <input type="checkbox" name="packaging_fee_confirmed" value="1">
                    Dikonfirmasi tidak ada biaya kemasan
                </label>
            </div>
            <div>
                <label class="field-label" for="rule-order">Biaya per pesanan (Rp)</label>
                <input class="field" type="number" id="rule-order" name="order_fee" value="0" min="0">
                <label class="mt-1 flex items-center gap-2 text-xs">
                    <input type="checkbox" name="order_fee_confirmed" value="1">
                    Dikonfirmasi tidak ada biaya tambahan
                </label>
            </div>

            <fieldset class="sm:col-span-2">
                <legend class="field-label">Jam antar</legend>
                <div class="grid gap-2">
                    @foreach(\App\Models\OperatingHour::DAYS as $day => $label)
                        <div class="grid items-center gap-2 sm:grid-cols-[7rem_1fr_1fr_auto_auto]">
                            <span class="text-sm font-bold">{{ $label }}</span>
                            <div>
                                <label class="field-label" for="dh-{{ $day }}-open">Buka</label>
                                <input class="field" type="time" id="dh-{{ $day }}-open" name="hours[{{ $day }}][open_time]" value="10:00">
                            </div>
                            <div>
                                <label class="field-label" for="dh-{{ $day }}-close">Tutup</label>
                                <input class="field" type="time" id="dh-{{ $day }}-close" name="hours[{{ $day }}][close_time]" value="21:00">
                            </div>
                            <label class="flex items-center gap-2 text-xs">
                                <input type="checkbox" name="hours[{{ $day }}][is_24h]" value="1">
                                24 jam
                            </label>
                            <label class="flex items-center gap-2 text-xs">
                                <input type="checkbox" name="hours[{{ $day }}][is_closed]" value="1">
                                Tutup
                            </label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="sm:col-span-2">
                <label class="field-label" for="rule-note">Catatan verifikasi</label>
                <input class="field" id="rule-note" name="note" maxlength="255">
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-primary">Simpan aturan</button>
            </div>
        </form>
    </section>

    <section class="mt-8">
        <h2 class="display text-2xl pb-3">Aturan tersimpan</h2>
        <ul class="card-grid fixed-2">
            @foreach($rules as $rule)
                <li>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <div>
                            <p class="font-extrabold">
                                {{ $rule->destination?->name ?? $rule->location?->name ?? 'Wilayah tidak dikenal' }}
                                <span class="tag ml-1">{{ $rule->delivery_type === 'mandiri' ? 'Kurir warung' : 'Pihak ketiga' }}</span>
                                <span class="tag">{{ $rule->is_served ? 'Dilayani' : 'Tidak dilayani' }}</span>
                            </p>
                            <p class="meta mt-1">
                                Minimum Rp{{ number_format($rule->minimum_subtotal, 0, ',', '.') }},
                                ongkir {{ $rule->delivery_fee_type === 'free' ? 'gratis' : ($rule->delivery_fee_type === 'fixed' ? 'Rp'.number_format($rule->delivery_fee, 0, ',', '.') : 'perlu konfirmasi') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($rule->isVerified())
                                <span class="tag tag-ok">Terverifikasi {{ $rule->verified_at->format('d M') }}</span>
                            @else
                                <span class="tag tag-warn">Perlu konfirmasi tarif</span>
                            @endif

                            <form method="POST" action="{{ route('admin.coverage.verify', $rule) }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost">Verifikasi</button>
                            </form>

                            <form method="POST" action="{{ route('admin.coverage.destroy', $rule) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-quiet">Hapus</button>
                            </form>
                        </div>
                    </div>

                    <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                        <div>
                            <div class="data-row">
                                <dt>Kemasan per orang</dt>
                                <dd>{{ $rule->packagingFeeKnown() ? 'Rp'.number_format($rule->packaging_fee_per_person, 0, ',', '.') : 'Perlu konfirmasi' }}</dd>
                            </div>
                            <div class="data-row">
                                <dt>Biaya per pesanan</dt>
                                <dd>{{ $rule->orderFeeKnown() ? 'Rp'.number_format($rule->order_fee, 0, ',', '.') : 'Perlu konfirmasi' }}</dd>
                            </div>
                            <div class="data-row">
                                <dt>Keterangan</dt>
                                <dd>{{ $rule->note ?: '-' }}</dd>
                            </div>
                        </div>

                        <div>
                            @foreach($rule->hours as $hour)
                                <div class="data-row">
                                    <dt>{{ \App\Models\OperatingHour::DAYS[$hour->day] }}</dt>
                                    <dd>
                                        @if($hour->is_closed)
                                            Tutup
                                        @else
                                            {{ $hour->is_24h ? '24 jam' : substr($hour->open_time, 0, 5).' - '.substr($hour->close_time, 0, 5) }}
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </div>
                    </dl>
                </li>
            @endforeach
        </ul>
    </section>
</x-admin-layout>
