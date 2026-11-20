<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $warung->warung_name }} - WarungHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800 antialiased">

    <!-- Navbar -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home', ['lat' => request('lat'), 'lng' => request('lng'), 'location_label' => request('location_label')]) }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700 hover:text-orange-600">
                &larr; Kembali ke Daftar Warung
            </a>
            <span class="font-bold text-lg text-gray-900">Warung<span class="text-orange-600">Hub</span></span>
        </div>
    </nav>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        @php
            $rule = $warung->deliveryRules->first();
        @endphp

        <!-- Kartu Profil Warung -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap gap-1.5 mb-2">
                        @foreach($warung->categories as $cat)
                            <span class="bg-orange-50 text-orange-700 text-xs font-semibold px-2.5 py-0.5 rounded-md">
                                {{ $cat->category_name }}
                            </span>
                        @endforeach
                        @if($distanceKm !== null)
                            <span class="bg-emerald-50 text-emerald-700 text-xs font-semibold px-2.5 py-0.5 rounded-md">
                                Jarak {{ $distanceKm }} km dari {{ $locationLabel }}
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900">{{ $warung->warung_name }}</h1>
                    <p class="text-sm text-gray-600 mt-1">{{ $warung->description }}</p>
                    <p class="text-xs text-gray-500 mt-3"><strong>Alamat Fisik:</strong> {{ $warung->address }}</p>
                    <p class="text-xs text-gray-500 mt-1"><strong>No. WhatsApp:</strong> +{{ $warung->whatsapp }}</p>
                </div>

                <!-- Kotak Ketentuan Delivery -->
                @if($rule)
                    <div class="bg-orange-50 border border-orange-100 rounded-xl p-4 text-xs space-y-1.5 shrink-0 md:w-72">
                        <h3 class="font-bold text-orange-900 text-sm mb-2">Ketentuan Layanan Delivery</h3>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Jenis Layanan:</span>
                            <span class="font-semibold text-gray-900">{{ ucfirst(str_replace('_', ' ', $rule->delivery_type)) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Radius Maksimal:</span>
                            <span class="font-semibold text-gray-900">{{ $rule->max_distance_km }} km</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Minimum Pembelian:</span>
                            <span class="font-semibold text-gray-900">Rp{{ number_format($rule->minimum_order, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Ongkos Kirim:</span>
                            <span class="font-semibold text-gray-900">
                                {{ $rule->is_fee_confirmed ? 'Rp' . number_format($rule->delivery_fee, 0, ',', '.') : 'Perlu Dikonfirmasi' }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Biaya Kemasan:</span>
                            <span class="font-semibold text-gray-900">
                                {{ $rule->is_fee_confirmed ? 'Rp' . number_format($rule->packaging_fee, 0, ',', '.') : 'Perlu Dikonfirmasi' }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Jadwal Operasional -->
            @if($warung->operatingHours->isNotEmpty())
                <div class="mt-6 pt-5 border-t border-gray-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Jadwal Operasional</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2 text-xs">
                        @foreach($warung->operatingHours as $hour)
                            <div class="bg-gray-50 rounded-lg p-2 text-center border border-gray-100">
                                <div class="font-bold text-gray-800">{{ $hour->day }}</div>
                                @if($hour->is_closed)
                                    <div class="text-red-600 font-medium mt-0.5">Tutup</div>
                                @else
                                    <div class="text-gray-600 mt-0.5">{{ substr($hour->open_time, 0, 5) }} - {{ substr($hour->close_time, 0, 5) }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Kotak Draf Pesan WhatsApp -->
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                <h2 class="text-base font-bold text-emerald-900">Tanyakan / Pesan via WhatsApp</h2>
                <button type="button" onclick="copyPhone('{{ $warung->whatsapp }}')"
                    class="text-xs bg-white border border-emerald-300 text-emerald-800 px-3 py-1 rounded-lg hover:bg-emerald-100 font-medium cursor-pointer self-start">
                    Salin Nomor WA (+{{ $warung->whatsapp }})
                </button>
            </div>
            <p class="text-xs text-emerald-800 mb-3">
                Anda dapat meninjau atau mengubah draf pesan di bawah ini sebelum membuka aplikasi WhatsApp. Konfirmasi stok, alamat lengkap, dan pembayaran dilakukan langsung dengan pemilik warung.
            </p>
            <textarea id="waDraftBox" rows="3"
                class="w-full rounded-xl border-emerald-300 text-sm text-gray-800 focus:border-emerald-600 focus:ring-emerald-600 mb-3">{{ $defaultDraft }}</textarea>
            <button type="button" onclick="openWhatsApp()"
                class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm transition cursor-pointer">
                Buka WhatsApp Sekarang &rarr;
            </button>
        </div>

        <!-- Daftar Menu -->
        <div>
            <h2 class="text-xl font-bold text-gray-900 mb-4">Daftar Menu & Harga</h2>

            @if($warung->menus->isEmpty())
                <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-sm text-gray-500">
                    Warung ini belum menambahkan daftar menu aktif. Gunakan tombol WhatsApp di atas untuk menanyakan menu hari ini.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($warung->menus as $menu)
                        <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-bold text-gray-900 text-base">{{ $menu->menu_name }}</h3>
                                    @if($menu->availability === 'tersedia')
                                        <span class="bg-emerald-100 text-emerald-800 text-xs font-semibold px-2 py-0.5 rounded shrink-0">Tersedia</span>
                                    @elseif($menu->availability === 'habis')
                                        <span class="bg-red-100 text-red-800 text-xs font-semibold px-2 py-0.5 rounded shrink-0">Habis</span>
                                    @else
                                        <span class="bg-amber-100 text-amber-800 text-xs font-semibold px-2 py-0.5 rounded shrink-0">Belum Diperbarui</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500 mt-1">{{ $menu->description }}</p>
                                @if($menu->status_updated_at)
                                    <p class="text-[11px] text-gray-400 mt-1">Status diperbarui: {{ $menu->status_updated_at->diffForHumans() }}</p>
                                @endif
                            </div>

                            <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                                <span class="font-extrabold text-orange-600 text-base">
                                    Rp{{ number_format($menu->price, 0, ',', '.') }}
                                </span>
                                <button type="button"
                                    onclick="setMenuDraft('{{ addslashes($menu->menu_name) }}', '{{ number_format($menu->price, 0, ',', '.') }}')"
                                    class="text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 px-3 py-1.5 rounded-lg transition cursor-pointer">
                                    + Masukkan ke Draf WA
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>

    <script>
        const warungPhone = "{{ $warung->whatsapp }}";
        const warungName = "{{ addslashes($warung->warung_name) }}";
        const tujuanLokasi = "{{ addslashes($locationLabel ?? 'lokasi saya') }}";

        function setMenuDraft(menuName, menuPrice) {
            const box = document.getElementById('waDraftBox');
            box.value = `Halo ${warungName}, saya menemukan warung Anda di WarungHub.\nSaya ingin memesan:\n- 1x ${menuName} (Rp${menuPrice})\nTujuan pengantaran: ${tujuanLokasi}\nApakah menu tersedia dan bisa diantar? Terima kasih!`;
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            box.focus();
        }

        function openWhatsApp() {
            const text = encodeURIComponent(document.getElementById('waDraftBox').value);
            window.open(`https://wa.me/${warungPhone}?text=${text}`, '_blank');
        }

        function copyPhone(phone) {
            navigator.clipboard.writeText('+' + phone);
            alert('Nomor WhatsApp +' + phone + ' berhasil disalin!');
        }
    </script>
</body>
</html>