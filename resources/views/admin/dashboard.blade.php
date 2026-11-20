<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-800 leading-tight">
                    Dashboard Administrator WarungHub
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Verifikasi pengajuan warung, moderasi status publikasi, dan kelola data master kategori.</p>
            </div>
            <a href="{{ route('home') }}" class="text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 px-3.5 py-2 rounded-lg self-start">
                Lihat Halaman Publik &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

            <!-- Ringkasan Statistik -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-gray-500">Total Warung Terdaftar</div>
                    <div class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['total'] }}</div>
                </div>
                <div class="bg-amber-50 rounded-2xl border border-amber-200 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-amber-800">Menunggu Verifikasi</div>
                    <div class="text-2xl font-extrabold text-amber-900 mt-1">{{ $stats['pending'] }}</div>
                </div>
                <div class="bg-emerald-50 rounded-2xl border border-emerald-200 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-emerald-800">Terbit (Publik)</div>
                    <div class="text-2xl font-extrabold text-emerald-900 mt-1">{{ $stats['published'] }}</div>
                </div>
                <div class="bg-red-50 rounded-2xl border border-red-200 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-red-800">Ditangguhkan</div>
                    <div class="text-2xl font-extrabold text-red-900 mt-1">{{ $stats['suspended'] }}</div>
                </div>
            </div>

            <!-- BAGIAN 1: MODERASI & VERIFIKASI WARUNG -->
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Antrean Verifikasi & Daftar Seluruh Warung</h3>
                    <p class="text-xs text-gray-500">Periksa kelengkapan profil, titik koordinat, kontak WhatsApp, dan daftar menu sebelum menyetujui publikasi.</p>
                </div>

                @if($warungs->isEmpty())
                    <p class="text-sm text-gray-500 text-center py-6">Belum ada warung yang terdaftar di sistem.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 text-gray-500 uppercase">
                                    <th class="py-3 px-3">Warung & Pemilik</th>
                                    <th class="py-3 px-3">Lokasi & Kontak</th>
                                    <th class="py-3 px-3">Ringkasan Data</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3 text-right">Tindakan Moderasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($warungs as $warung)
                                    @php $rule = $warung->deliveryRules->first(); @endphp
                                    <tr class="{{ $warung->status === 'pending' ? 'bg-amber-50/40' : '' }}">
                                        <td class="py-3.5 px-3 align-top">
                                            <div class="font-bold text-gray-900 text-sm">{{ $warung->warung_name }}</div>
                                            <div class="text-gray-600 mt-0.5">Pemilik: {{ $warung->owner->name ?? '-' }}</div>
                                            <div class="text-[11px] text-gray-400">{{ $warung->owner->email ?? '' }}</div>
                                        </td>

                                        <td class="py-3.5 px-3 align-top max-w-xs">
                                            <div class="text-gray-700">{{ $warung->address }}</div>
                                            <div class="text-[11px] text-gray-500 mt-1">
                                                GPS: {{ $warung->latitude }}, {{ $warung->longitude }}
                                            </div>
                                            <div class="text-[11px] font-semibold text-emerald-700 mt-0.5">
                                                WA: +{{ $warung->whatsapp }}
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-3 align-top">
                                            <div>Menu Aktif: <strong>{{ $warung->menus->count() }}</strong> item</div>
                                            @if($rule)
                                                <div class="text-gray-600 mt-0.5">
                                                    Radius: {{ $rule->max_distance_km }} km &bull; Ongkir: Rp{{ number_format($rule->delivery_fee, 0, ',', '.') }}
                                                </div>
                                            @endif
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @foreach($warung->categories as $cat)
                                                    <span class="bg-gray-100 text-gray-700 px-1.5 py-0.5 rounded text-[10px]">{{ $cat->category_name }}</span>
                                                @endforeach
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-3 align-top">
                                            @if($warung->status === 'published')
                                                <span class="bg-emerald-100 text-emerald-800 font-bold px-2.5 py-1 rounded-full">Terbit</span>
                                            @elseif($warung->status === 'pending')
                                                <span class="bg-amber-100 text-amber-800 font-bold px-2.5 py-1 rounded-full">Menunggu Verifikasi</span>
                                            @elseif($warung->status === 'suspended')
                                                <span class="bg-red-100 text-red-800 font-bold px-2.5 py-1 rounded-full">Ditangguhkan</span>
                                            @elseif($warung->status === 'archived')
                                                <span class="bg-slate-200 text-slate-700 font-bold px-2.5 py-1 rounded-full">Diarsipkan</span>
                                            @else
                                                <span class="bg-gray-100 text-gray-700 font-bold px-2.5 py-1 rounded-full">Draf</span>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-3 align-top text-right space-y-1.5">
                                            @if($warung->status !== 'published')
                                                <form action="{{ route('admin.warungs.approve', $warung->id) }}" method="POST" class="inline-block">
                                                    @csrf
                                                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3 py-1.5 rounded-lg cursor-pointer">
                                                        Setujui & Terbitkan
                                                    </button>
                                                </form>
                                            @endif

                                            @if($warung->status === 'pending')
                                                <form action="{{ route('admin.warungs.reject', $warung->id) }}" method="POST" class="inline-block">
                                                    @csrf
                                                    <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-bold px-3 py-1.5 rounded-lg cursor-pointer">
                                                        Kembalikan ke Draf
                                                    </button>
                                                </form>
                                            @endif

                                            @if($warung->status === 'published')
                                                <form action="{{ route('admin.warungs.suspend', $warung->id) }}" method="POST" class="inline-block"
                                                      onsubmit="return confirm('Tangguhkan warung ini agar tidak tampil di publik?')">
                                                    @csrf
                                                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold px-3 py-1.5 rounded-lg cursor-pointer">
                                                        Tangguhkan
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- BAGIAN 2: KELOLA DATA MASTER KATEGORI -->
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Kelola Master Kategori Makanan</h3>
                    <p class="text-xs text-gray-500">Kategori ini digunakan sebagai filter pencarian di halaman beranda dan pilihan profil warung.</p>
                </div>

                <!-- Form Tambah Kategori -->
                <form action="{{ route('admin.categories.store') }}" method="POST" class="flex flex-col sm:flex-row gap-2 max-w-md">
                    @csrf
                    <input type="text" name="category_name" required placeholder="Nama kategori baru (misal: Soto & Sup)"
                        class="w-full rounded-xl border-gray-300 text-xs">
                    <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white font-bold px-4 py-2 rounded-xl text-xs shrink-0 cursor-pointer">
                        + Tambah Kategori
                    </button>
                </form>

                <!-- Daftar Kategori -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-2">
                    @foreach($categories as $category)
                        <div class="border border-gray-200 rounded-xl p-3 flex items-center justify-between gap-2 bg-gray-50/50">
                            <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" class="flex items-center gap-1.5 flex-1">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="category_name" value="{{ $category->category_name }}" required
                                    class="w-full rounded-lg border-gray-300 text-xs py-1">
                                <button type="submit" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer">
                                    Ubah
                                </button>
                            </form>

                            <form action="{{ route('admin.categories.destroy', $category->id) }}" method="POST"
                                  onsubmit="return confirm('Hapus kategori {{ $category->category_name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-bold px-2 py-1 cursor-pointer" title="Digunakan {{ $category->warungs_count }} warung">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>