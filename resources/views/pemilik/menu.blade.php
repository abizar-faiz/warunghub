<x-pemilik-layout :title="'Menu '.$warung->name.' - Warunghub'">
    <header class="flex flex-wrap items-baseline justify-between gap-3 pb-6">
        <div>
            <p class="eyebrow">Menu dan kombinasi</p>
            <h1 class="display mt-2 text-3xl">{{ $warung->name }}</h1>
            <p class="meta mt-1">{{ $warung->menus->where('is_active', true)->count() }} menu aktif. Harga wajib lebih dari nol.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pemilik.dashboard') }}" class="btn btn-ghost">Kembali</a>
            <a href="{{ route('pemilik.availability.index', $warung) }}" class="btn btn-ghost">Ketersediaan</a>
            <a href="{{ route('pemilik.warung.edit', $warung) }}" class="btn btn-ghost">Profil warung</a>
        </div>
    </header>

    <section class="panel p-5">
        <h2 class="display text-xl pb-1">Tambah menu</h2>
        <p class="meta pb-3">Pilih jenis yang tepat: paket satu orang atau pasangan nasi dan lauk dipakai untuk rekomendasi budget.</p>
        <form method="POST" action="{{ route('pemilik.menu.store', $warung) }}" class="grid gap-3 sm:grid-cols-2">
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
                <input class="field" id="menu-portion" name="portion_size" maxlength="50" placeholder="Contoh: 1 porsi">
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
        <div class="flex flex-wrap items-baseline justify-between gap-3 pb-3">
            <h2 class="display text-2xl">Daftar menu</h2>
            <p class="meta">Klik Sunting untuk mengubah nama, harga, atau menonaktifkan menu.</p>
        </div>

        @if($warung->menus->isEmpty())
            <div class="panel p-6">
                <p class="lede">Belum ada menu. Warung tidak bisa diajukan verifikasi tanpa minimal satu menu aktif berharga valid.</p>
            </div>
        @else
            <ul class="grid gap-4 md:grid-cols-2">
                @foreach($warung->menus as $menu)
                    <li class="panel p-4">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="font-extrabold">{{ $menu->name }}</p>
                            <div class="flex flex-wrap gap-1">
                                <span class="tag">{{ ucfirst($menu->menu_type) }}</span>
                                @if(! $menu->is_active)
                                    <span class="tag tag-warn">Nonaktif</span>
                                @endif
                            </div>
                        </div>

                        <p class="meta mt-1">{{ $menu->description ?: 'Tanpa deskripsi' }} &middot; {{ $menu->portion_size ?: 'Porsi standar' }}</p>

                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                            <p class="money">Rp{{ number_format($menu->price, 0, ',', '.') }}</p>
                            <p class="meta">{{ $menu->is_active ? 'Aktif dan bisa dipesan' : 'Dinonaktifkan' }}</p>
                        </div>

                        <details class="mt-3">
                            <summary class="btn btn-ghost btn-block">Sunting menu</summary>
                            <form method="POST" action="{{ route('pemilik.menu.update', $menu) }}" class="mt-3 grid gap-2">
                                @csrf
                                @method('PATCH')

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

                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="field-label" for="price-{{ $menu->id }}">Harga (Rp)</label>
                                        <input class="field" type="number" id="price-{{ $menu->id }}" name="price" value="{{ $menu->price }}" min="1" required>
                                    </div>
                                    <div>
                                        <label class="field-label" for="portion-{{ $menu->id }}">Porsi</label>
                                        <input class="field" id="portion-{{ $menu->id }}" name="portion_size" value="{{ $menu->portion_size }}" maxlength="50">
                                    </div>
                                </div>

                                <div>
                                    <label class="field-label" for="description-{{ $menu->id }}">Deskripsi</label>
                                    <textarea class="field" id="description-{{ $menu->id }}" name="description" rows="2">{{ $menu->description }}</textarea>
                                </div>

                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="is_active" value="1" @checked($menu->is_active)>
                                    Menu aktif dan bisa dipesan
                                </label>

                                <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                            </form>
                        </details>

                        <form method="POST" action="{{ route('pemilik.menu.destroy', $menu) }}" class="mt-2"
                              onsubmit="return confirm('Hapus menu {{ addslashes($menu->name) }}? Kombinasi yang memakainya juga akan hilang.')">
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
        <div class="flex flex-wrap items-baseline justify-between gap-3 pb-1">
            <h2 class="display text-2xl">Kombinasi makan</h2>
            <p class="meta">{{ $warung->mealCombinations->count() }} kombinasi</p>
        </div>
        <p class="meta pb-3">Rekomendasi budget hanya memakai kombinasi yang Anda izinkan di sini: paket satu orang, atau pasangan satu nasi dan satu lauk.</p>

        @if($warung->mealCombinations->isNotEmpty())
            <ul class="grid gap-3 md:grid-cols-2">
                @foreach($warung->mealCombinations as $combination)
                    <li class="panel p-4">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="font-bold">
                                {{ $combination->type === 'package' ? 'Paket satu orang' : 'Nasi + Lauk' }}
                            </p>
                            <span class="tag">{{ $combination->menus()->count() }} komponen</span>
                        </div>
                        <p class="meta mt-1">{{ $combination->menus()->pluck('name')->join(' + ') }}</p>
                        <form method="POST" action="{{ route('pemilik.menu.combination.destroy', $combination) }}" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-quiet">Hapus kombinasi</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('pemilik.menu.combination.store', $warung) }}" class="panel p-4 mt-4 grid gap-3 sm:grid-cols-2">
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
            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-ghost">Simpan kombinasi</button>
            </div>
        </form>
    </section>
</x-pemilik-layout>
