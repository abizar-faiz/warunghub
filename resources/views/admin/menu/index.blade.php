<x-admin-layout :title="'Menu '.$warung->name.' - Admin Warunghub'">
    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Menu dan kombinasi</p>
            <h1 class="display mt-2 text-3xl">{{ $warung->name }}</h1>
            <p class="meta mt-1">Harga lebih dari nol. Kombinasi hanya dari menu warung yang sama.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.warung.edit', $warung) }}" class="btn btn-ghost">Profil warung</a>
            <a href="{{ route('admin.coverage.index', $warung) }}" class="btn btn-ghost">Cakupan</a>
            <a href="{{ route('admin.availability.index', $warung) }}" class="btn btn-ghost">Ketersediaan</a>
        </div>
    </header>

    <section class="panel p-5">
        <h2 class="display text-xl pb-3">Tambah menu</h2>
        <form method="POST" action="{{ route('admin.menu.store', $warung) }}" class="grid gap-3 sm:grid-cols-2">
            @csrf
            <div>
                <label class="field-label" for="menu-name">Nama menu</label>
                <input class="field" id="menu-name" name="name" required maxlength="255">
            </div>
            <div>
                <label class="field-label" for="menu-price">Harga (Rp)</label>
                <input class="field" type="number" id="menu-price" name="price" min="1" required>
            </div>
            <div>
                <label class="field-label" for="menu-type">Jenis menu</label>
                <select class="field" id="menu-type" name="menu_type" required>
                    <option value="paket">Paket satu orang</option>
                    <option value="nasi">Nasi</option>
                    <option value="lauk">Lauk</option>
                    <option value="minuman">Minuman</option>
                    <option value="camilan">Camilan</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="menu-portion">Ukuran porsi</label>
                <input class="field" id="menu-portion" name="portion_size" maxlength="50">
            </div>
            <div class="sm:col-span-2">
                <label class="field-label" for="menu-description">Deskripsi</label>
                <textarea class="field" id="menu-description" name="description" rows="2"></textarea>
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-primary">Tambah menu</button>
            </div>
        </form>
    </section>

    <section class="mt-8">
        <h2 class="display text-2xl pb-3">Daftar menu</h2>
        @if($warung->menus->isEmpty())
            <div class="panel p-6">
                <p class="lede">Belum ada menu. Warung tidak bisa terbit tanpa minimal satu menu aktif berharga valid.</p>
            </div>
        @else
            <ul class="card-grid fixed-2">
                @foreach($warung->menus as $menu)
                    <li>
                        <form method="POST" action="{{ route('admin.menu.update', $menu) }}" class="grid gap-2">
                            @csrf
                            @method('PATCH')
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <p class="font-extrabold">{{ $menu->name }}</p>
                                <span class="tag">{{ ucfirst($menu->menu_type) }}</span>
                            </div>

                            <div>
                                <label class="field-label" for="price-{{ $menu->id }}">Harga (Rp)</label>
                                <input class="field" type="number" id="price-{{ $menu->id }}" name="price" value="{{ $menu->price }}" min="1" required>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="field-label" for="name-{{ $menu->id }}">Nama</label>
                                    <input class="field" id="name-{{ $menu->id }}" name="name" value="{{ $menu->name }}" required maxlength="255">
                                </div>
                                <div>
                                    <label class="field-label" for="type-{{ $menu->id }}">Jenis</label>
                                    <select class="field" id="type-{{ $menu->id }}" name="menu_type">
                                        @foreach(\App\Models\Menu::TYPES as $type)
                                            <option value="{{ $type }}" @selected($menu->menu_type === $type)>{{ ucfirst($type) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="is_active" value="1" @checked($menu->is_active)>
                                Menu aktif
                            </label>

                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-ghost">Simpan</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('admin.menu.destroy', $menu) }}" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-quiet">Hapus menu</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mt-8">
        <h2 class="display text-2xl pb-3">Kombinasi makan</h2>
        <p class="meta pb-3">Paket satu orang atau pasangan satu nasi dan satu lauk. Rekomendasi hanya memakai kombinasi yang diizinkan di sini.</p>

        <form method="POST" action="{{ route('admin.menu.combination.store', $warung) }}" class="panel p-4 grid gap-3 sm:grid-cols-4">
            @csrf
            <div>
                <label class="field-label" for="comb-type">Tipe kombinasi</label>
                <select class="field" id="comb-type" name="type" required>
                    <option value="package">Paket satu orang</option>
                    <option value="pair">Nasi + lauk</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="comb-package">Menu paket</label>
                <select class="field" id="comb-package" name="package_menu_id">
                    <option value="">Pilih menu paket</option>
                    @foreach($warung->menus->where('menu_type', 'paket') as $menu)
                        <option value="{{ $menu->id }}">{{ $menu->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="comb-rice">Menu nasi</label>
                <select class="field" id="comb-rice" name="rice_menu_id">
                    <option value="">Pilih menu nasi</option>
                    @foreach($warung->menus->where('menu_type', 'nasi') as $menu)
                        <option value="{{ $menu->id }}">{{ $menu->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="comb-side">Menu lauk</label>
                <select class="field" id="comb-side" name="side_menu_id">
                    <option value="">Pilih menu lauk</option>
                    @foreach($warung->menus->where('menu_type', 'lauk') as $menu)
                        <option value="{{ $menu->id }}">{{ $menu->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-4">
                <button type="submit" class="btn btn-primary">Simpan kombinasi</button>
            </div>
        </form>

        <ul class="mt-4 card-grid fixed-2">
            @foreach($warung->mealCombinations as $combination)
                <li>
                    <p class="font-bold">
                        {{ $combination->type === 'package' ? 'Paket' : 'Nasi + Lauk' }}:
                        {{ $combination->menus()->pluck('name')->join(' + ') }}
                    </p>
                    <p class="meta mt-1">Kunci {{ $combination->key() }}</p>
                    <form method="POST" action="{{ route('admin.menu.combination.destroy', $combination) }}" class="mt-2">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-quiet">Hapus kombinasi</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
</x-admin-layout>
