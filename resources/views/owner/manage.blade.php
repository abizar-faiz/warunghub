<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-xl text-gray-800 leading-tight">Kelola: {{ $warung->warung_name }}</h2>
                <p class="text-xs text-gray-500">Perbarui menu harian, harga, jadwal, dan status publikasi warung Anda.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-gray-600 hover:text-orange-600">&larr; Semua Warung Saya</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3 rounded-xl">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3 rounded-xl">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Bar Status Publikasi & Aksi Pengajuan -->
            <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Status Publikasi Saat Ini</span>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="text-base font-extrabold text-gray-900 uppercase">{{ $warung->status }}</span>
                        @if($warung->status === 'draft')
                            <span class="text-xs text-gray-500">(Lengkapi menu lalu ajukan verifikasi ke Admin)</span>
                        @elseif($warung->status === 'pending')
                            <span class="text-xs text-amber-700">(Sedang dalam antrean peninjauan Administrator)</span>
                        @elseif($warung->status === 'published')
                            <span class="text-xs text-emerald-700">(Tampil aktif pada direktori publik)</span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if($warung->status === 'draft')
                        <form action="{{ route('owner.warungs.submit', $warung->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl cursor-pointer">
                                Ajukan Publikasi ke Administrator
                            </button>
                        </form>
                    @elseif($warung->status === 'published' || $warung->status === 'archived')
                        <form action="{{ route('owner.warungs.archive', $warung->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold px-4 py-2.5 rounded-xl cursor-pointer">
                                {{ $warung->status === 'published' ? 'Arsipkan Warung' : 'Ajukan Terbit Kembali' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- BAGIAN 1: KELOLA MENU & LAUK HARI INI -->
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-5">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Kelola Menu & Status Lauk Hari Ini</h3>
                    <p class="text-xs text-gray-500">Gunakan tombol status ketersediaan untuk memperbarui stok harian secara instan. Mengubah harga tidak otomatis mengubah status ketersediaan.</p>
                </div>

                <!-- Form Tambah Menu Baru -->
                <form action="{{ route('owner.menus.store', $warung->id) }}" method="POST"
                      class="bg-orange-50/70 border border-orange-100 rounded-xl p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Nama Menu *</label>
                        <input type="text" name="menu_name" required placeholder="Nasi Ayam Geprek" class="w-full rounded-lg border-gray-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Harga (Rp) *</label>
                        <input type="number" name="price" required min="500" placeholder="15000" class="w-full rounded-lg border-gray-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Jenis Sajian *</label>
                        <select name="menu_type" class="w-full rounded-lg border-gray-300 text-xs">
                            <option value="paket">Paket Lengkap</option>
                            <option value="nasi">Nasi</option>
                            <option value="lauk">Lauk Saja</option>
                            <option value="minuman">Minuman</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Status Awal *</label>
                        <select name="availability" class="w-full rounded-lg border-gray-300 text-xs">
                            <option value="tersedia">Tersedia</option>
                            <option value="habis">Habis</option>
                            <option value="belum_diperbarui">Belum Diperbarui</option>
                        </select>
                    </div>
                    <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white font-bold py-2 px-4 rounded-lg text-xs cursor-pointer">
                        + Tambah Menu
                    </button>
                </form>

                <!-- Tabel Daftar Menu -->
                @if($warung->menus->isEmpty())
                    <p class="text-sm text-gray-500 text-center py-4">Belum ada menu terdaftar pada warung ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 text-gray-500 uppercase">
                                    <th class="py-3 px-2">Menu</th>
                                    <th class="py-3 px-2">Harga</th>
                                    <th class="py-3 px-2">Status Lauk Hari Ini</th>
                                    <th class="py-3 px-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($warung->menus as $menu)
                                    <tr>
                                        <td class="py-3 px-2">
                                            <div class="font-bold text-gray-900 text-sm">{{ $menu->menu_name }}</div>
                                            <div class="text-[11px] text-gray-400">
                                                Jenis: {{ ucfirst($menu->menu_type) }} &bull;
                                                Diperbarui: {{ $menu->status_updated_at ? $menu->status_updated_at->diffForHumans() : 'Belum pernah' }}
                                            </div>
                                        </td>
                                        <td class="py-3 px-2">
                                            <form action="{{ route('owner.menus.price', $menu->id) }}" method="POST" class="flex items-center gap-1">
                                                @csrf
                                                @method('PATCH')
                                                <input type="number" name="price" value="{{ $menu->price }}" class="w-24 rounded-lg border-gray-300 text-xs py-1">
                                                <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-2 py-1 rounded text-[11px] font-semibold cursor-pointer">
                                                    Simpan
                                                </button>
                                            </form>
                                        </td>
                                        <td class="py-3 px-2">
                                            <form action="{{ route('owner.menus.availability', $menu->id) }}" method="POST" class="flex flex-wrap gap-1">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" name="availability" value="tersedia"
                                                    class="px-2.5 py-1 rounded-md font-bold cursor-pointer {{ $menu->availability === 'tersedia' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-emerald-50' }}">
                                                    Tersedia
                                                </button>
                                                <button type="submit" name="availability" value="habis"
                                                    class="px-2.5 py-1 rounded-md font-bold cursor-pointer {{ $menu->availability === 'habis' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-red-50' }}">
                                                    Habis
                                                </button>
                                                <button type="submit" name="availability" value="belum_diperbarui"
                                                    class="px-2.5 py-1 rounded-md font-bold cursor-pointer {{ $menu->availability === 'belum_diperbarui' ? 'bg-amber-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-amber-50' }}">
                                                    Belum Update
                                                </button>
                                            </form>
                                        </td>
                                        <td class="py-3 px-2 text-right">
                                            <form action="{{ route('owner.menus.destroy', $menu->id) }}" method="POST" onsubmit="return confirm('Hapus menu ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- BAGIAN 2: EDIT PROFIL, ATURAN DELIVERY & JADWAL -->
            @php
                $rule = $warung->deliveryRules->first();
                $selectedCategories = $warung->categories->pluck('id')->toArray();
            @endphp
            <form action="{{ route('owner.warungs.update', $warung->id) }}" method="POST" enctype="multipart/form-data"
                  class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <h3 class="text-lg font-bold text-gray-900">Pengaturan Profil, Delivery & Jadwal Operasional</h3>
                    <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-2 rounded-lg mt-2">
                        <strong>Catatan Moderasi:</strong> Perubahan menu, harga, jadwal, dan ongkir langsung berlaku. Namun, perubahan <strong>nama warung, alamat/koordinat, atau nomor WhatsApp</strong> pada warung yang sudah terbit akan memerlukan verifikasi ulang Administrator dan membuat warung sementara tidak tampil ke publik.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Nama Warung</label>
                        <input type="text" name="warung_name" value="{{ old('warung_name', $warung->warung_name) }}" required class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Nomor WhatsApp</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp', $warung->whatsapp) }}" required class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border-gray-300 text-sm">{{ old('description', $warung->description) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Fisik</label>
                    <textarea name="address" rows="2" required class="w-full rounded-xl border-gray-300 text-sm">{{ old('address', $warung->address) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Latitude</label>
                        <input type="text" name="latitude" value="{{ old('latitude', $warung->latitude) }}" required class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Longitude</label>
                        <input type="text" name="longitude" value="{{ old('longitude', $warung->longitude) }}" required class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kategori</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($categories as $cat)
                            <label class="inline-flex items-center gap-1.5 text-xs bg-gray-50 border border-gray-200 px-3 py-1.5 rounded-lg cursor-pointer">
                                <input type="checkbox" name="categories[]" value="{{ $cat->id }}"
                                    {{ in_array($cat->id, $selectedCategories) ? 'checked' : '' }} class="rounded text-orange-600">
                                <span>{{ $cat->category_name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Aturan Delivery -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Radius Maksimal (km)</label>
                        <input type="number" step="0.1" name="max_distance_km" value="{{ $rule->max_distance_km ?? 2.5 }}" required class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Jenis Pengantaran</label>
                        <select name="delivery_type" class="w-full rounded-xl border-gray-300 text-sm">
                            <option value="mandiri" {{ ($rule->delivery_type ?? '') === 'mandiri' ? 'selected' : '' }}>Kurir Warung (Mandiri)</option>
                            <option value="pihak_ketiga" {{ ($rule->delivery_type ?? '') === 'pihak_ketiga' ? 'selected' : '' }}>Pihak Ketiga</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Minimum Pembelian (Rp)</label>
                        <input type="number" name="minimum_order" value="{{ $rule->minimum_order ?? 0 }}" required class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Ongkos Kirim (Rp)</label>
                        <input type="number" name="delivery_fee" value="{{ $rule->delivery_fee ?? 0 }}" required class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Biaya Kemasan / Orang (Rp)</label>
                        <input type="number" name="packaging_fee" value="{{ $rule->packaging_fee ?? 0 }}" required class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                </div>

                <div class="flex flex-wrap gap-4">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700">
                        <input type="checkbox" name="is_fee_confirmed" value="1" {{ ($rule->is_fee_confirmed ?? true) ? 'checked' : '' }} class="rounded text-orange-600">
                        Biaya ongkir & kemasan sudah pasti (terkonfirmasi)
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700">
                        <input type="checkbox" name="delivery_active" value="1" {{ $warung->delivery_active ? 'checked' : '' }} class="rounded text-orange-600">
                        Layanan delivery aktif
                    </label>
                </div>

                <!-- Jadwal Operasional -->
                <div class="pt-3 border-t">
                    <label class="block text-xs font-bold text-gray-700 mb-2">Jadwal Operasional Harian</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
                        @foreach($warung->operatingHours as $hour)
                            <div class="bg-gray-50 border border-gray-200 rounded-xl p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between font-bold text-gray-800">
                                    <span>{{ $hour->day }}</span>
                                    <label class="inline-flex items-center gap-1 text-[11px] text-red-600 font-normal">
                                        <input type="checkbox" name="hours[{{ $hour->id }}][is_closed]" value="1" {{ $hour->is_closed ? 'checked' : '' }}>
                                        Tutup
                                    </label>
                                </div>
                                <div class="flex items-center gap-1">
                                    <input type="time" name="hours[{{ $hour->id }}][open_time]" value="{{ substr($hour->open_time, 0, 5) }}" class="w-full rounded border-gray-300 text-xs py-1">
                                    <span>-</span>
                                    <input type="time" name="hours[{{ $hour->id }}][close_time]" value="{{ substr($hour->close_time, 0, 5) }}" class="w-full rounded border-gray-300 text-xs py-1">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pt-4 border-t flex justify-end">
                    <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm cursor-pointer">
                        Simpan Perubahan Warung
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>