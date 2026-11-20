<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-xl text-gray-800 leading-tight">Daftarkan Warung Baru (Draf)</h2>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-gray-600 hover:text-orange-600">&larr; Kembali ke Dashboard</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <form action="{{ route('owner.warungs.store') }}" method="POST" enctype="multipart/form-data"
                  class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-6">
                @csrf

                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-700 text-xs p-4 rounded-xl">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Bagian 1: Identitas Warung -->
                <div class="space-y-4">
                    <h3 class="text-base font-bold text-gray-900 border-b pb-2">1. Identitas & Lokasi Warung</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Warung *</label>
                            <input type="text" name="warung_name" value="{{ old('warung_name') }}" required
                                placeholder="Contoh: Warung Podomoro Sukapura"
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nomor WhatsApp Pemesanan *</label>
                            <input type="text" name="whatsapp" value="{{ old('whatsapp') }}" required
                                placeholder="Contoh: 081234567890"
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Singkat Usaha</label>
                        <textarea name="description" rows="2" placeholder="Jelaskan menu andalan warung Anda..."
                            class="w-full rounded-xl border-gray-300 text-sm">{{ old('description') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Lengkap Fisik *</label>
                        <textarea name="address" rows="2" required placeholder="Contoh: Jl. Sukapura No. 12, Dayeuhkolot, Bandung"
                            class="w-full rounded-xl border-gray-300 text-sm">{{ old('address') }}</textarea>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-700">Koordinat Lokasi Warung (Untuk Perhitungan Radius Delivery) *</span>
                            <button type="button" onclick="fillCurrentGps()" class="text-xs bg-emerald-600 text-white px-3 py-1 rounded-lg font-semibold cursor-pointer">
                                Ambil Koordinat GPS Saat Ini
                            </button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] text-gray-600 mb-1">Latitude (Contoh area Telkom: -6.9730)</label>
                                <input type="text" id="latField" name="latitude" value="{{ old('latitude', '-6.97300000') }}" required
                                    class="w-full rounded-lg border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] text-gray-600 mb-1">Longitude (Contoh area Telkom: 107.6303)</label>
                                <input type="text" id="lngField" name="longitude" value="{{ old('longitude', '107.63030000') }}" required
                                    class="w-full rounded-lg border-gray-300 text-sm">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kategori Makanan (Pilih minimal 1) *</label>
                        <div class="flex flex-wrap gap-3 mt-1">
                            @foreach($categories as $cat)
                                <label class="inline-flex items-center gap-1.5 text-xs bg-gray-50 border border-gray-200 px-3 py-1.5 rounded-lg cursor-pointer">
                                    <input type="checkbox" name="categories[]" value="{{ $cat->id }}" class="rounded text-orange-600">
                                    <span>{{ $cat->category_name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Foto Tempat / Banner Warung (Opsional, Maks. 2MB)</label>
                        <input type="file" name="photo" accept="image/*" class="text-xs text-gray-600">
                    </div>
                </div>

                <!-- Bagian 2: Aturan Delivery -->
                <div class="space-y-4">
                    <h3 class="text-base font-bold text-gray-900 border-b pb-2">2. Ketentuan Layanan & Biaya Delivery</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Radius Maksimal (km) *</label>
                            <input type="number" step="0.1" name="max_distance_km" value="{{ old('max_distance_km', '2.5') }}" required
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Jenis Pengantaran *</label>
                            <select name="delivery_type" class="w-full rounded-xl border-gray-300 text-sm">
                                <option value="mandiri">Kurir Warung (Mandiri)</option>
                                <option value="pihak_ketiga">Pihak Ketiga</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Minimum Pembelian (Rp) *</label>
                            <input type="number" name="minimum_order" value="{{ old('minimum_order', '10000') }}" required
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Ongkos Kirim (Rp) *</label>
                            <input type="number" name="delivery_fee" value="{{ old('delivery_fee', '2000') }}" required
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Biaya Kemasan per Orang (Rp) *</label>
                            <input type="number" name="packaging_fee" value="{{ old('packaging_fee', '0') }}" required
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-4 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700">
                            <input type="checkbox" name="is_fee_confirmed" value="1" checked class="rounded text-orange-600">
                            Biaya ongkir & kemasan sudah pasti (terkonfirmasi untuk kalkulasi anggaran)
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700">
                            <input type="checkbox" name="delivery_active" value="1" checked class="rounded text-orange-600">
                            Layanan delivery aktif
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t flex justify-end">
                    <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm cursor-pointer">
                        Simpan sebagai Draf & Lanjut Kelola Menu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function fillCurrentGps() {
            if (!navigator.geolocation) return alert('Browser tidak mendukung GPS.');
            navigator.geolocation.getCurrentPosition(function (pos) {
                document.getElementById('latField').value = pos.coords.latitude.toFixed(8);
                document.getElementById('lngField').value = pos.coords.longitude.toFixed(8);
            }, function () {
                alert('Gagal membaca GPS. Silakan isi koordinat secara manual.');
            });
        }
    </script>
</x-app-layout>