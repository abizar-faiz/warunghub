<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Makan Sesuai Kantong - WarungHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800 antialiased">

    <!-- Navbar -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="bg-orange-600 text-white font-bold px-2.5 py-1 rounded-lg text-lg">W</span>
                <span class="font-bold text-xl text-gray-900">Warung<span class="text-orange-600">Hub</span></span>
            </a>
            <a href="{{ route('home') }}" class="text-sm font-semibold text-gray-600 hover:text-orange-600">
                &larr; Kembali ke Direktori Utama
            </a>
        </div>
    </nav>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <!-- Header & Form Input Rekomendasi -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <span class="inline-block bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-1 rounded-md mb-2">
                Fitur Pendukung Opsional
            </span>
            <h1 class="text-2xl font-extrabold text-gray-900">Makan Sesuai Kantong</h1>
            <p class="text-sm text-gray-600 mt-1 mb-5">
                Masukkan total anggaran, jumlah orang (1–10), lokasi pengantaran, dan jam layanan hari ini (<strong>{{ $todayName }}</strong>). Sistem menghitung estimasi subtotal makanan, ongkir, serta biaya kemasan.
            </p>

            <form id="recForm" action="{{ route('rekomendasi') }}" method="GET" class="space-y-4">
                <input type="hidden" name="lat" id="latInput" value="{{ request('lat') }}">
                <input type="hidden" name="lng" id="lngInput" value="{{ request('lng') }}">
                <input type="hidden" name="location_label" id="labelInput" value="{{ request('location_label') }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Budget Total -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Total Budget (Rp) *</label>
                        <input type="number" name="budget" required min="5000" step="500"
                            value="{{ $budget ?? 20000 }}" placeholder="Contoh: 20000"
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                    </div>

                    <!-- Jumlah Orang -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Jumlah Orang (1 - 10) *</label>
                        <select name="people"
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                            @for($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}" {{ $people == $i ? 'selected' : '' }}>{{ $i }} Orang</option>
                            @endfor
                        </select>
                    </div>

                    <!-- Tujuan Pengantaran -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Tujuan Pengantaran</label>
                        <select name="preset" onchange="clearGps()"
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                            <option value="">-- Semua Wilayah / GPS --</option>
                            @foreach($presets as $key => $loc)
                                <option value="{{ $key }}" {{ request('preset') === $key ? 'selected' : '' }}>
                                    {{ $loc['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Waktu Layanan Hari Ini -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Waktu Layanan ({{ $todayName }}) *</label>
                        <input type="time" name="service_time" required value="{{ $serviceTime }}"
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="useGps()"
                            class="text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 px-3 py-2 rounded-lg transition cursor-pointer">
                            Gunakan Koordinat GPS Perangkat
                        </button>
                        @if($locationLabel)
                            <span class="text-xs text-gray-600">Aktif: <strong>{{ $locationLabel }}</strong></span>
                        @endif
                    </div>

                    <button type="submit"
                        class="bg-orange-600 hover:bg-orange-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm transition cursor-pointer">
                        Hitung Rekomendasi
                    </button>
                </div>
                <p id="gps-msg" class="text-xs text-red-600 hidden"></p>
            </form>
        </div>

        <!-- Hasil Pencarian Rekomendasi -->
        @if($hasSearched)
            @if($confirmedResults->isEmpty() && $unconfirmedResults->isEmpty())
                <!-- Keadaan Kosong dengan Alasan yang Dapat Ditindaklanjuti -->
                <div class="bg-white rounded-2xl border border-amber-200 p-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-2">Belum Ditemukan Pilihan yang Memenuhi Semua Ketentuan</h2>
                    <p class="text-sm text-gray-600 mb-3">Berdasarkan data warung dan perhitungan anggaran Anda, berikut penyebabnya:</p>
                    <ul class="list-disc list-inside text-sm text-amber-900 bg-amber-50 rounded-xl p-4 space-y-1.5 mb-4">
                        @foreach($emptyReasons as $reason)
                            <li>{{ $reason }}</li>
                        @endforeach
                    </ul>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('home') }}" class="bg-orange-600 text-white text-xs font-bold px-4 py-2.5 rounded-lg hover:bg-orange-700">
                            Lihat Semua Daftar Warung & Hubungi Pemilik
                        </a>
                    </div>
                </div>
            @else
                <!-- Kelompok 1: Biaya Lengkap Terkonfirmasi -->
                @if($confirmedResults->isNotEmpty())
                    <div class="space-y-4">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Pilihan Sesuai Anggaran (Biaya Lengkap Terkonfirmasi)</h2>
                            <p class="text-xs text-gray-500">Total estimasi sudah memperhitungkan subtotal makanan, ongkir, dan biaya kemasan. Kesepakatan akhir tetap dikonfirmasi via WhatsApp.</p>
                        </div>

                        @foreach($confirmedResults as $item)
                            <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm space-y-4">
                                <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                                    <div>
                                        <span class="text-xs font-bold text-orange-600">{{ $item->warung->warung_name }}</span>
                                        <h3 class="text-lg font-extrabold text-gray-900">
                                            {{ $item->people }}x {{ $item->menu->menu_name }}
                                        </h3>
                                        <p class="text-xs text-gray-500 mt-0.5">{{ $item->menu->description }}</p>
                                    </div>

                                    <!-- Rincian Total Estimasi -->
                                    <div class="bg-gray-50 rounded-xl p-3.5 text-xs space-y-1 shrink-0 md:w-72 border border-gray-100">
                                        <div class="flex justify-between">
                                            <span>Subtotal ({{ $item->people }}x Rp{{ number_format($item->menu->price, 0, ',', '.') }}):</span>
                                            <span class="font-semibold">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Ongkos Kirim:</span>
                                            <span class="font-semibold">Rp{{ number_format($item->delivery_fee, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Biaya Kemasan:</span>
                                            <span class="font-semibold">Rp{{ number_format($item->packaging_total, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="flex justify-between pt-1.5 border-t border-gray-200 text-sm font-extrabold text-emerald-700">
                                            <span>Total Estimasi:</span>
                                            <span>Rp{{ number_format($item->total_estimasi, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Kotak Alasan Rekomendasi -->
                                <div class="bg-emerald-50/70 border border-emerald-100 rounded-xl p-3.5">
                                    <h4 class="text-xs font-bold text-emerald-900 mb-1.5">Alasan Rekomendasi (Berdasarkan Data Aktual):</h4>
                                    <ul class="list-disc list-inside text-xs text-emerald-800 space-y-1">
                                        @foreach($item->reasons as $r)
                                            <li>{{ $r }}</li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                                    <a href="{{ route('warung.show', $item->warung->id) }}" class="text-xs font-semibold text-gray-600 hover:text-orange-600">
                                        Lihat Profil Lengkap Warung &rarr;
                                    </a>
                                    <a href="{{ $item->wa_url }}" target="_blank"
                                       class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition">
                                        Tanyakan / Pesan via WhatsApp
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Kelompok 2: Biaya Tambahan Perlu Dikonfirmasi -->
                @if($unconfirmedResults->isNotEmpty())
                    <div class="space-y-4 pt-4">
                        <div>
                            <h2 class="text-lg font-bold text-amber-900">Pilihan dengan Biaya Tambahan Perlu Dikonfirmasi</h2>
                            <p class="text-xs text-gray-600">Subtotal makanan masuk dalam anggaran, namun ongkir atau biaya kemasan belum ditetapkan oleh pemilik sehingga tidak dianggap nol.</p>
                        </div>

                        @foreach($unconfirmedResults as $item)
                            <div class="bg-white rounded-2xl border border-amber-200 p-5 shadow-sm space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <span class="bg-amber-100 text-amber-800 text-[11px] font-bold px-2 py-0.5 rounded">Ongkir / Kemasan Perlu Dikonfirmasi</span>
                                        <h3 class="text-base font-bold text-gray-900 mt-1">{{ $item->people }}x {{ $item->menu->menu_name }} — {{ $item->warung->warung_name }}</h3>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs text-gray-500">Subtotal Makanan:</span>
                                        <div class="text-base font-extrabold text-orange-600">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <a href="{{ $item->wa_url }}" target="_blank"
                                   class="inline-block bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2 rounded-lg transition">
                                    Konfirmasi Biaya & Pesan via WhatsApp
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        @endif
    </main>

    <script>
        function useGps() {
            const msg = document.getElementById('gps-msg');
            msg.classList.remove('hidden');
            msg.textContent = 'Mengambil koordinat GPS...';

            if (!navigator.geolocation) {
                msg.textContent = 'Browser tidak mendukung GPS.';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    document.getElementById('latInput').value = pos.coords.latitude.toFixed(8);
                    document.getElementById('lngInput').value = pos.coords.longitude.toFixed(8);
                    document.getElementById('labelInput').value = 'Lokasi GPS Perangkat';
                    document.querySelector('select[name="preset"]').value = '';
                    msg.classList.add('hidden');
                    document.getElementById('recForm').submit();
                },
                function () {
                    msg.textContent = 'Izin GPS ditolak. Silakan pilih tujuan pengantaran secara manual.';
                }
            );
        }

        function clearGps() {
            document.getElementById('latInput').value = '';
            document.getElementById('lngInput').value = '';
            document.getElementById('labelInput').value = '';
        }
    </script>
</body>
</html>