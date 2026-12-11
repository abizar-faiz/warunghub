<x-pemilik-layout title="Tambah warung - Warunghub">
    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Warung baru</p>
            <h1 class="display mt-2 text-3xl">Daftarkan warung</h1>
            <p class="lede mt-2">Isi data dasar. Setelah tersimpan, Anda bisa menambah menu dan mengajukan verifikasi ke admin.</p>
        </div>
        <a href="{{ route('pemilik.dashboard') }}" class="btn btn-ghost">Kembali</a>
    </header>

    <form method="POST" action="{{ route('pemilik.warung.store') }}" class="panel p-5 grid gap-4 sm:grid-cols-2">
        @csrf

        <div class="sm:col-span-2">
            <label class="field-label" for="name">Nama warung</label>
            <input class="field" id="name" name="name" value="{{ old('name') }}" required maxlength="255">
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label class="field-label" for="description">Deskripsi singkat</label>
            <textarea class="field" id="description" name="description" rows="3">{{ old('description') }}</textarea>
        </div>

        <div class="sm:col-span-2">
            <label class="field-label" for="address">Alamat fisik</label>
            <textarea class="field" id="address" name="address" rows="2" required>{{ old('address') }}</textarea>
            @error('address')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="field-label" for="location_id">Wilayah</label>
            <select class="field" id="location_id" name="location_id" required>
                <option value="">Pilih wilayah</option>
                @foreach($locations as $location)
                    <option value="{{ $location->id }}" @selected((string) old('location_id') === (string) $location->id)>
                        {{ ucfirst($location->type) }} {{ $location->label() }}
                    </option>
                @endforeach
            </select>
            @error('location_id')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="field-label" for="whatsapp">Nomor WhatsApp</label>
            <input class="field" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" required inputmode="tel">
            <p class="meta mt-1">Nomor 08 dinormalisasi ke 628 untuk tautan WhatsApp.</p>
            @error('whatsapp')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label class="field-label" for="photo">Foto warung (JPG, PNG, WebP, maksimal 2 MB)</label>
            <input class="field" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        </div>

        <div class="sm:col-span-2">
            <span class="field-label">Kategori</span>
            <div class="grid gap-1 sm:grid-cols-3">
                @foreach($categories as $category)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                            @checked(in_array($category->id, old('categories', [])))>
                        {{ $category->name }}
                    </label>
                @endforeach
            </div>
            @error('categories')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <button type="submit" class="btn btn-primary">Simpan warung</button>
        </div>
    </form>
</x-pemilik-layout>
