<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WarungHub - Direktori Warung Delivery Area Kampus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800 antialiased">

    <!-- Navbar -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="bg-orange-600 text-white font-bold px-2.5 py-1 rounded-lg text-lg">W</span>
                <span class="font-bold text-xl text-gray-900">Warung<span class="text-orange-600">Hub</span></span>
            </a>

            <div class="flex items-center gap-3 text-sm font-medium">
                <a href="{{ route('rekomendasi') }}" class="bg-amber-100 text-amber-800 hover:bg-amber-200 px-3.5 py-2 rounded-lg font-semibold transition">
                    Makan Sesuai Kantong
                </a>

                @auth
                    <a href="{{ route('dashboard') }}" class="bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition">
                        Dashboard ({{ auth()->user()->role === 'admin' ? 'Admin' : 'Pemilik' }})
                    </a>
                @else
                    <a href="{{ route('login') }}" class="text-gray-600 hover:text-orange-600 px-3 py-2">Masuk Pemilik</a>
                    <a href="{{ route('register') }}" class="bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition">
                        Daftarkan Warung
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Hero & Pengaturan Lokasi -->
    <section class="bg-gradient-to-br from-orange-600 to-amber-600 text-white py-10 px-4">
        <div class="max-w-4xl mx-auto text-center">
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight mb-3">
                Cari Warung Delivery Sekitar Kampus Tanpa Potongan Komisi
            </h1>
            <p class="text-orange-100 text-sm sm:text-base max-w-2xl mx-auto mb-6">
                Cek menu, harga asli warung, dan radius pengantaran ke kos atau kampusmu. Pesan langsung ke pemilik warung via WhatsApp.
            </p>

            <!-- Kotak Penentuan Lokasi -->
            <div class="bg-white text-gray-800 rounded-2xl shadow-lg p-4 sm:p-6 text-left">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-gray-100">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-orange-600">Langkah 1: Tujuan Pengantaran</span>
                        <p class="text-sm text-gray-600 mt-0.5">
                            @if($locationLabel)
                                Lokasi aktif: <strong class="text-gray-900">{{ $locationLabel }}</strong>
                                <span class="text-xs text-gray-400">({{ $userLat }}, {{ $userLng }})</span>
                            @else
                                Belum ada titik lokasi dipilih (menampilkan semua warung aktif).
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="getGpsLocation()"
                            class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold px-3.5 py-2 rounded-lg transition cursor-pointer">
                            Gunakan Lokasi GPS Saya
                        </button>
                        @if($userLat !== null)
                            <a href="{{ route('home') }}"
                                class="inline-flex items-center bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs sm:text-sm font-medium px-3 py-2 rounded-lg transition">
                                Reset Lokasi
                            </a>
                        @endif
                    </div>
                </div>

                <p id="gps-status" class="text-xs text-red-600 mt-2 hidden"></p>

                <!-- Form Filter & Lokasi Manual -->
                <form id="filterForm" action="{{ route('home') }}" method="GET" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <input type="hidden" name="lat" id="latInput" value="{{ request('lat') }}">
                    <input type="hidden" name="lng" id="lngInput" value="{{ request('lng') }}">
                    <input type="hidden" name="location_label" id="labelInput" value="{{ request('location_label') }}">

                    <!-- Pilih Titik Tujuan Manual -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Atau Pilih Tujuan Manual</label>
                        <select name="preset" onchange="clearGpsAndSubmit()"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                            <option value="">-- Semua Wilayah --</option>
                            @foreach($presets as $key => $loc)
                                <option value="{{ $key }}" {{ request('preset') === $key ? 'selected' : '' }}>
                                    {{ $loc['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Cari Nama Warung -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Nama Warung</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Contoh: Ayam Bakar..."
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                    </div>

                    <!-- Filter Kategori -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Kategori Makanan</label>
                        <select name="category"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->category_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filter Jenis Delivery & Tombol Cari -->
                    <div class="flex flex-col justify-between">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Pengantaran</label>
                            <div class="flex gap-2">
                                <select name="delivery_type"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                                    <option value="">Semua Jenis</option>
                                    <option value="mandiri" {{ request('delivery_type') === 'mandiri' ? 'selected' : '' }}>Kurir Warung (Mandiri)</option>
                                    <option value="pihak_ketiga" {{ request('delivery_type') === 'pihak_ketiga' ? 'selected' : '' }}>Pihak Ketiga</option>
                                </select>
                                <button type="submit"
                                    class="bg-orange-600 hover:bg-orange-700 text-white font-semibold px-4 py-2 rounded-lg text-sm transition shrink-0 cursor-pointer">
                                    Cari
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Daftar Warung -->
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-gray-900">
                    @if($locationLabel)
                        Warung yang Melayani Pengantaran ke {{ $locationLabel }}
                    @else
                        Daftar Warung Delivery Terdaftar
                    @endif
                </h2>
                <p class="text-sm text-gray-500">Ditemukan {{ $warungs->count() }} warung yang sesuai kriteria.</p>
            </div>
        </div>

        @if($warungs->isEmpty())
            <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center">
                <h3 class="text-lg font-bold text-gray-900 mb-1">Belum ada warung yang mencakup lokasi atau filter ini</h3>
                <p class="text-sm text-gray-500 max-w-md mx-auto mb-4">
                    Coba pilih titik tujuan lain yang lebih dekat dengan area kampus, ubah filter kategori, atau reset pengaturan pencarian.
                </p>
                <a href="{{ route('home') }}" class="inline-block bg-orange-600 text-white text-sm font-semibold px-4 py-2 rounded-lg hover:bg-orange-700">
                    Tampilkan Semua Warung
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($warungs as $warung)
                    @php
                        $rule = $warung->deliveryRules->first();
                    @endphp
                    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <!-- Foto / Placeholder -->
                            <div class="h-40 bg-gradient-to-r from-amber-100 to-orange-100 flex items-center justify-center relative">
                                @if($warung->photo)
                                    <img src="{{ asset('storage/' . $warung->photo) }}" alt="{{ $warung->warung_name }}" class="w-full h-full object-cover">
                                @else
                                    <span class="text-orange-700 font-bold text-lg px-4 text-center">{{ $warung->warung_name }}</span>
                                @endif

                                @if(isset($warung->distance_km))
                                    <span class="absolute top-3 right-3 bg-emerald-600 text-white text-xs font-bold px-2.5 py-1 rounded-full shadow">
                                        Jarak {{ $warung->distance_km }} km
                                    </span>
                                @endif
                            </div>

                            <div class="p-5">
                                <!-- Badge Kategori -->
                                <div class="flex flex-wrap gap-1.5 mb-2">
                                    @foreach($warung->categories as $cat)
                                        <span class="bg-orange-50 text-orange-700 text-xs font-medium px-2 py-0.5 rounded-md">
                                            {{ $cat->category_name }}
                                        </span>
                                    @endforeach
                                </div>

                                <h3 class="text-lg font-bold text-gray-900 mb-1">{{ $warung->warung_name }}</h3>
                                <p class="text-xs text-gray-500 line-clamp-2 mb-3">{{ $warung->address }}</p>

                                @if($rule)
                                    <div class="bg-gray-50 rounded-xl p-3 text-xs text-gray-600 space-y-1">
                                        <div class="flex justify-between">
                                            <span>Radius Antar:</span>
                                            <span class="font-semibold text-gray-900">Maks. {{ $rule->max_distance_km }} km ({{ ucfirst(str_replace('_', ' ', $rule->delivery_type)) }})</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Ongkir / Min. Beli:</span>
                                            <span class="font-semibold text-gray-900">
                                                Rp{{ number_format($rule->delivery_fee, 0, ',', '.') }} / Min. Rp{{ number_format($rule->minimum_order, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="px-5 pb-5">
                            <a href="{{ route('warung.show', ['warung' => $warung->id, 'lat' => $userLat, 'lng' => $userLng, 'location_label' => $locationLabel]) }}"
                               class="block w-full text-center bg-orange-600 hover:bg-orange-700 text-white font-semibold py-2.5 rounded-xl text-sm transition">
                                Lihat Detail & Menu ({{ $warung->menus->count() }})
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </main>

    <script>
        function getGpsLocation() {
            const statusEl = document.getElementById('gps-status');
            statusEl.classList.remove('hidden');
            statusEl.classList.remove('text-red-600');
            statusEl.classList.add('text-emerald-600');
            statusEl.textContent = 'Meminta izin akses lokasi GPS perangkat...';

            if (!navigator.geolocation) {
                statusEl.classList.replace('text-emerald-600', 'text-red-600');
                statusEl.textContent = 'Browser Anda tidak mendukung GPS. Silakan pilih titik tujuan manual.';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    document.getElementById('latInput').value = position.coords.latitude.toFixed(8);
                    document.getElementById('lngInput').value = position.coords.longitude.toFixed(8);
                    document.getElementById('labelInput').value = 'Lokasi GPS Perangkat Anda';
                    const presetSelect = document.querySelector('select[name="preset"]');
                    if (presetSelect) presetSelect.value = '';
                    document.getElementById('filterForm').submit();
                },
                function () {
                    statusEl.classList.replace('text-emerald-600', 'text-red-600');
                    statusEl.textContent = 'Izin lokasi ditolak atau GPS tidak aktif. Silakan pilih titik tujuan manual di bawah.';
                }
            );
        }

        function clearGpsAndSubmit() {
            document.getElementById('latInput').value = '';
            document.getElementById('lngInput').value = '';
            document.getElementById('labelInput').value = '';
            document.getElementById('filterForm').submit();
        }
    </script>
</body>
</html>