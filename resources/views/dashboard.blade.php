<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-800 leading-tight">
                    Dashboard Pemilik Warung
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Kelola profil usaha, menu harian, jadwal, dan ketentuan delivery warung Anda.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 px-3.5 py-2 rounded-lg">
                    Lihat Beranda Publik
                </a>
                <a href="{{ route('owner.warungs.create') }}" class="text-xs font-bold bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg">
                    + Daftarkan Warung Baru
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3 rounded-xl">
                    {{ session('success') }}
                </div>
            @endif

            @if($warungs->isEmpty())
                <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center shadow-sm">
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Anda Belum Memiliki Warung Terdaftar</h3>
                    <p class="text-sm text-gray-500 max-w-md mx-auto mb-5">
                        Mulai buat draf profil warung Anda, lengkapi daftar menu dan radius pengantaran, lalu ajukan verifikasi agar tampil di halaman publik WarungHub.
                    </p>
                    <a href="{{ route('owner.warungs.create') }}" class="inline-block bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl">
                        + Buat Draf Warung Pertama
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach($warungs as $warung)
                        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    @if($warung->status === 'published')
                                        <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2.5 py-1 rounded-full">Terbit (Publik)</span>
                                    @elseif($warung->status === 'pending')
                                        <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-1 rounded-full">Menunggu Verifikasi Admin</span>
                                    @elseif($warung->status === 'draft')
                                        <span class="bg-gray-100 text-gray-700 text-xs font-bold px-2.5 py-1 rounded-full">Draf (Belum Diajukan)</span>
                                    @elseif($warung->status === 'archived')
                                        <span class="bg-slate-200 text-slate-700 text-xs font-bold px-2.5 py-1 rounded-full">Diarsipkan</span>
                                    @else
                                        <span class="bg-red-100 text-red-800 text-xs font-bold px-2.5 py-1 rounded-full">Ditangguhkan</span>
                                    @endif

                                    <span class="text-xs font-semibold {{ $warung->delivery_active ? 'text-emerald-600' : 'text-red-500' }}">
                                        {{ $warung->delivery_active ? 'Delivery Aktif' : 'Delivery Nonaktif' }}
                                    </span>
                                </div>

                                <h3 class="text-lg font-extrabold text-gray-900">{{ $warung->warung_name }}</h3>
                                <p class="text-xs text-gray-500 mt-1">{{ $warung->address }}</p>
                                <p class="text-xs text-gray-600 mt-2">
                                    <strong>WhatsApp:</strong> +{{ $warung->whatsapp }} &bull;
                                    <strong>Total Menu:</strong> {{ $warung->menus->count() }} item
                                </p>
                            </div>

                            <div class="pt-4 border-t border-gray-100 flex items-center justify-between gap-2">
                                @if($warung->status === 'published')
                                    <a href="{{ route('warung.show', $warung->id) }}" target="_blank" class="text-xs font-semibold text-gray-600 hover:text-orange-600">
                                        Lihat Halaman Publik &nearr;
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">Belum tampil di publik</span>
                                @endif

                                <a href="{{ route('owner.warungs.manage', $warung->id) }}"
                                   class="bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold px-4 py-2 rounded-lg transition">
                                    Kelola Warung & Menu &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>