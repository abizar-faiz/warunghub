<x-public-layout title="Warung sekitar kampus · Warunghub">
    @php
        $filters = request()->only(['search', 'kategori', 'delivery', 'buka', 'urut']);
        $filtered = $search !== '' || $categorySlug || $deliveryType || $openOnly || $sort;
    @endphp
    <x-slot:locationPicker>
        <details class="location-picker" data-popover data-gps-scope="navigate" data-gps-url="{{ route('home', $filters) }}">
            <summary>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                </svg>
                <span>{{ $area?->name ?? ($hasPoint ? 'Di luar area' : 'Atur lokasi') }}</span>
            </summary>
            <div class="drop-panel">
                @if($hasPoint)
                    <strong>{{ $point }}</strong>
                    <p class="meta">{{ $area ? 'Sistem mencocokkannya ke wilayah '.$area->label() : 'Belum ada wilayah layanan yang memuat titik ini' }}</p>
                    <a class="btn btn-quiet" href="{{ route('home', ['lupa' => 1] + $filters) }}">Lupakan lokasi</a>
                @else
                    <strong>Lokasi belum diketahui</strong>
                    <p class="meta">Gunakan GPS untuk melihat warung yang mengantar ke tempatmu.</p>
                @endif
                <button type="button" class="btn btn-primary" data-gps-button>{{ $hasPoint ? 'Perbarui lokasi' : 'Pakai GPS saya' }}</button>
                <p class="meta" data-gps-status role="status"></p>
            </div>
        </details>
    </x-slot:locationPicker>

    <section class="wrap directory">
        <div class="directory-title">
            <h1>Warung sekitar</h1>
        </div>
        <form id="directory-search" method="GET" action="{{ route('home') }}" role="search">
            <div class="find-row">
                <div class="find-input">
                    <input class="field" type="search" name="search" value="{{ $search }}" aria-label="Cari warung atau menu" placeholder="Cari warung atau menu…" enterkeyhint="search">
                    <button type="submit" aria-label="Cari">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                    </button>
                </div>
                <details data-popover class="filter-box">
                    <summary class="btn btn-ghost"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7h3m5 0h10M3 17h10m5 0h3"/><circle cx="8.5" cy="7" r="2.5"/><circle cx="15.5" cy="17" r="2.5"/></svg>Filter{{ ($openOnly || $deliveryType) ? ' ('.((int) $openOnly + (int) (bool) $deliveryType).')' : '' }}</summary>
                    <div class="drop-panel">
                        <label><input type="checkbox" name="buka" value="1" @checked($openOnly)> Buka sekarang</label>
                        <label for="delivery">Pengantaran</label>
                        <select class="field" id="delivery" name="delivery">
                            <option value="">Semua jenis</option>
                            <option value="mandiri" @selected($deliveryType === 'mandiri')>Kurir warung</option>
                            <option value="pihak_ketiga" @selected($deliveryType === 'pihak_ketiga')>Pihak ketiga</option>
                        </select>
                        <button class="btn btn-primary" type="submit">Terapkan filter</button>
                    </div>
                </details>
            </div>
            <div class="browse-controls">
                <div class="category-tabs" role="group" aria-label="Kategori warung">
                    <label><input class="sr-only" type="radio" name="kategori" value="" @checked(!$categorySlug)>Semua</label>
                    @foreach($categories as $category)
                        <label><input class="sr-only" type="radio" name="kategori" value="{{ $category->slug }}" @checked($categorySlug === $category->slug)>{{ $category->name }}</label>
                    @endforeach
                </div>
                <select class="directory-sort" aria-label="Urutkan warung" name="urut" data-sort>
                    <option value="">Nama A–Z</option>
                    <option value="termurah" @selected($sort === 'termurah')>Termurah</option>
                </select>
            </div>
        </form>
        <section class="budget-banner" aria-labelledby="budget-heading">
            <h2 id="budget-heading">Budget makan <em>hari ini?</em></h2>
            <p>Pilih budget total untuk cari menu dan cek ongkir.</p>
            <div class="budget-options">
                @foreach([15000, 20000, 30000] as $amount)
                    <a href="{{ route('rekomendasi', ['budget' => $amount, 'draft' => 1]) }}">Rp{{ number_format($amount, 0, ',', '.') }}</a>
                @endforeach
                <a href="{{ route('rekomendasi') }}">Lainnya <span aria-hidden="true">→</span></a>
            </div>
        </section>
        <div class="results-note meta">
            <span>{{ $area ? 'Mengantar ke '.$area->label() : 'Warung terverifikasi' }} · {{ $warungs->total() }} hasil</span>
            @if($filtered)
                <a href="{{ route('home') }}" class="underline">Reset filter</a>
            @elseif($hasPoint && !$area)
                <a href="{{ route('home', ['lupa'=>1]) }}" class="underline">GPS di luar area · Lupakan lokasi</a>
            @endif
        </div>
        @if($warungs->isEmpty())
            <div class="panel p-8">
                <h2 class="display text-xl">Belum ada warung yang cocok</h2>
                <p class="lede mt-2">
                    @if($openOnly)
                        Tidak ada warung yang sedang buka dan mengantar saat ini. Matikan filter "Buka sekarang" untuk melihat semua warung, termasuk yang tutup.
                    @elseif($hasPoint && ! $area)
                        Lokasimu di luar jangkauan. Buka menu lokasi untuk memperbarui atau melupakan titik GPS.
                    @elseif($search || $categorySlug || $deliveryType)
                        Coba kata lain atau hapus filter untuk melihat lebih banyak warung.
                    @elseif($area)
                        Wilayah ini belum punya layanan terkonfirmasi. Coba titik lain, atau lihat semua warung yang terbit.
                    @else
                        Filter yang dipilih belum menemukan warung. Longgarkan kategori atau jenis pengantaran.
                    @endif
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    @if($openOnly || $sort)
                        <a href="{{ request()->fullUrlWithQuery(['buka' => null, 'urut' => null]) }}" class="btn btn-primary">Tampilkan semua warung</a>
                    @endif
                    <a href="{{ route('home') }}" class="btn btn-ghost">Hapus pencarian dan filter</a>
                    <a href="{{ route('rekomendasi') }}" class="btn btn-ghost">Cari sesuai budget</a>
                </div>
            </div>
        @else
            <ul class="shop-list">
                @foreach($warungs as $warung)
                    @php
                        $summary = $summaries[$warung->id];
                        $match = $search !== '' ? $warung->menus->first(fn ($menu) => $menu->is_active && mb_stripos($menu->name, $search) !== false) : null;
                        $link = route('warung.show', ['slug' => $warung->slug] + $filters + request()->only('page'));
                    @endphp
                    <li>
                        <a class="shop {{ $warung->photo ? '' : 'no-photo' }}" href="{{ $link }}{{ $match ? '#menu-'.$match->id : '' }}">
                            <div class="shop-cover">
                                @if($warung->photo)
                                    <img src="{{ asset('storage/'.$warung->photo) }}" alt="" width="640" height="320" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}">
                                @else
                                    <span aria-hidden="true">{{ mb_strtoupper(mb_substr($warung->name, 0, 1)) }}</span>
                                @endif
                                <span class="tag tag-{{ $summary['status_tone'] }}">{{ $summary['status_label'] }}</span>
                            </div>
                            <div class="shop-info">
                                <h2>{{ $warung->name }}</h2>
                                <p class="meta">{{ $match?->name ?? ($warung->categories->pluck('name')->join(' · ') ?: $warung->address) }}</p>
                                <div class="shop-cost">
                                    @if($summary['price_from'])
                                        <strong>Mulai Rp{{ number_format($summary['price_from'], 0, ',', '.') }}</strong>
                                    @else
                                        <span>{{ $summary['sold_out_count'] ? 'Menu habis' : 'Menu belum dikonfirmasi' }}</span>
                                    @endif
                                    <span>{{ $summary['fee_label'] ?? 'Ongkir perlu konfirmasi' }}</span>
                                </div>
                                @if(!$summary['is_open'] && $summary['next_open'])
                                    <p class="meta">{{ $summary['next_open'] }}</p>
                                @endif
                                <span class="sr-only">Lihat menu · {{ $summary['available_count'] }} menu tersedia</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if($warungs->hasPages())
                <nav aria-label="Navigasi halaman" class="mt-6 flex items-center justify-between gap-1">
                    @if($warungs->onFirstPage())
                        <span class="btn btn-ghost" aria-disabled="true">Sebelumnya</span>
                    @else
                        <a href="{{ $warungs->previousPageUrl() }}" class="btn btn-ghost" rel="prev">Sebelumnya</a>
                    @endif

                    <p class="meta">{{ $warungs->currentPage() }} dari {{ $warungs->lastPage() }}</p>

                    @if($warungs->hasMorePages())
                        <a href="{{ $warungs->nextPageUrl() }}" class="btn btn-ghost" rel="next">Berikutnya</a>
                    @else
                        <span class="btn btn-ghost" aria-disabled="true">Berikutnya</span>
                    @endif
                </nav>
            @endif
        @endif
    </section>
</x-public-layout>
