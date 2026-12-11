<x-admin-layout title="Lokasi dan titik tujuan - Admin Warunghub">
    <header class="pb-6">
        <p class="eyebrow">Data master</p>
        <h1 class="display mt-2 text-3xl">Wilayah dan titik tujuan</h1>
        <p class="lede mt-2">Hierarki kota/kabupaten, kecamatan, kelurahan. Titik publik seperti kos, kampus, dan kantor terhubung ke satu kelurahan atau kecamatan.</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="panel p-5">
            <h2 class="display text-xl pb-3">Tambah wilayah</h2>
            <form method="POST" action="{{ route('admin.location.store') }}" class="grid gap-3">
                @csrf
                <div>
                    <label class="field-label" for="code">Kode wilayah</label>
                    <input class="field" id="code" name="code" required maxlength="30">
                </div>
                <div>
                    <label class="field-label" for="loc-name">Nama</label>
                    <input class="field" id="loc-name" name="name" required maxlength="255">
                </div>
                <div>
                    <label class="field-label" for="type">Tipe</label>
                    <select class="field" id="type" name="type" required>
                        <option value="kota">Kota/Kabupaten</option>
                        <option value="kecamatan">Kecamatan</option>
                        <option value="kelurahan">Kelurahan</option>
                    </select>
                </div>
                <div>
                    <label class="field-label" for="parent_id">Induk wilayah</label>
                    <select class="field" id="parent_id" name="parent_id">
                        <option value="">Tanpa induk</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ ucfirst($location->type) }} - {{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Tambah wilayah</button>
            </form>
        </section>

        <section class="panel p-5">
            <h2 class="display text-xl pb-3">Tambah titik tujuan publik</h2>
            <form method="POST" action="{{ route('admin.destination.store') }}" class="grid gap-3">
                @csrf
                <div>
                    <label class="field-label" for="dest-name">Nama titik</label>
                    <input class="field" id="dest-name" name="name" required maxlength="255">
                </div>
                <div>
                    <label class="field-label" for="dest-type">Tipe titik</label>
                    <select class="field" id="dest-type" name="type" required>
                        <option value="kos">Kos</option>
                        <option value="kampus">Kampus</option>
                        <option value="kantor">Kantor</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="field-label" for="dest-location">Wilayah</label>
                    <select class="field" id="dest-location" name="location_id" required>
                        <option value="">Pilih wilayah</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ ucfirst($location->type) }} - {{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="field-label" for="dest-lat">Latitude</label>
                        <input class="field" id="dest-lat" name="latitude" type="number" step="0.00000001" min="-90" max="90">
                    </div>
                    <div>
                        <label class="field-label" for="dest-lng">Longitude</label>
                        <input class="field" id="dest-lng" name="longitude" type="number" step="0.00000001" min="-180" max="180">
                    </div>
                </div>
                <p class="meta">Koordinat dipakai untuk mencocokkan GPS pengunjung ke titik publik ini.</p>
                <button type="submit" class="btn btn-primary">Tambah titik</button>
            </form>
        </section>
    </div>

    <section class="mt-8">
        <h2 class="display text-2xl pb-3">Daftar wilayah</h2>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="rule text-left">
                        <th class="py-3 pr-3 font-bold">Nama</th>
                        <th class="py-3 pr-3 font-bold">Tipe</th>
                        <th class="py-3 pr-3 font-bold">Induk</th>
                        <th class="py-3 pr-3 font-bold">Titik</th>
                        <th class="py-3 font-bold">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($locations as $location)
                        <tr class="rule">
                            <td class="py-3 pr-3 font-semibold">{{ $location->name }}</td>
                            <td class="py-3 pr-3">{{ ucfirst($location->type) }}</td>
                            <td class="py-3 pr-3">{{ $location->parent?->name ?? '-' }}</td>
                            <td class="py-3 pr-3">{{ $location->destinations_count }}</td>
                            <td class="py-3">
                                <form method="POST" action="{{ route('admin.location.destroy', $location) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-quiet">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-8">
        <h2 class="display text-2xl pb-3">Daftar titik tujuan</h2>
        <ul class="card-grid fixed-2">
            @foreach($destinations as $destination)
                <li>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="font-extrabold">{{ $destination->name }}</p>
                        <span class="tag">{{ ucfirst($destination->type) }}</span>
                    </div>
                    <p class="meta mt-1">{{ $destination->location->name }}</p>
                    <form method="POST" action="{{ route('admin.destination.destroy', $destination) }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-quiet">Hapus titik</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
</x-admin-layout>
