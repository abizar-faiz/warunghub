<x-public-layout title="Warunghub, direktori warung delivery sekitar kampus">
    <section class="wrap pt-4 sm:pt-6" aria-label="Pencarian dan filter warung">
        <form action="{{ route('home') }}" method="GET" class="search-deck" data-gps-scope="form" data-autosubmit>
            <div class="search-row">
                <div>
                    <label class="field-label" for="search">Cari warung</label>
                    <div class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="m20 20-3.5-3.5"/>
                        </svg>
                        <input class="field" type="search" id="search" name="search" value="{{ $search }}" placeholder="Contoh: ayam bakar" autocomplete="off" enterkeyhint="search">
                    </div>
                </div>

                <div>
                    <label class="field-label" for="kategori">Kategori</label>
                    <select class="field" id="kategori" name="kategori">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="field-label" for="delivery">Pengantaran</label>
                    <select class="field" id="delivery" name="delivery">
                        <option value="">Semua jenis</option>
                        <option value="mandiri" @selected($deliveryType === 'mandiri')>Kurir warung</option>
                        <option value="pihak_ketiga" @selected($deliveryType === 'pihak_ketiga')>Pihak ketiga</option>
                    </select>
                </div>

                <div class="search-submit">
                    <button type="submit" class="btn btn-primary" data-loading-label="Mencari...">Cari warung</button>
                </div>
            </div>

            <div class="loc-strip">
                <span class="loc-pin" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                </span>

                <div class="loc-text">
                    @if($hasPoint)
                        <p class="loc-title">{{ $point }}</p>
                        <p class="meta">
                            @if($area)
                                Titik GPS persis. Sistem mencocokkannya ke wilayah {{ $area->label() }}.
                            @else
                                Titik GPS persis. Belum ada wilayah layanan yang memuat titik ini.
                            @endif
                        </p>
                    @else
                        <p class="loc-title">Lokasi belum diketahui</p>
                        <p class="meta">Aktifkan GPS agar sistem mencocokkan koordinatmu dengan wilayah layanan. Alamat pribadi tidak disimpan.</p>
                    @endif
                    <p class="meta" data-gps-status role="status"></p>
                </div>

                <div class="loc-actions">
                    <button type="button" class="btn btn-ghost" data-gps-button>Pakai GPS saya</button>
                    @if($hasPoint)
                        <a href="{{ request()->fullUrlWithQuery(['lupa' => 1, 'lat' => null, 'lng' => null]) }}" class="btn btn-quiet">Lupakan lokasi</a>
                    @endif
                </div>
            </div>

            @if($openOnly)
                <input type="hidden" name="buka" value="1">
            @endif
            @if($sort)
                <input type="hidden" name="urut" value="{{ $sort }}">
            @endif
            <input type="hidden" name="lat" value="{{ request('lat') }}">
            <input type="hidden" name="lng" value="{{ request('lng') }}">
        </form>
    </section>

    <section class="wrap pt-7 pb-10">
        <div class="list-top">
            <div>
                <p class="eyebrow">Direktori warung</p>
                <h1 class="display mt-1 text-3xl sm:text-[2.5rem]" id="direktori-judul">
                    @if($area)
                        Mengantar ke {{ $area->label() }}
                    @else
                        Warung terverifikasi
                    @endif
                </h1>
                <p class="meta mt-1">
                    @if($area)
                        {{ $warungs->total() }} warung cocok dengan filter ini
                    @else
                        {{ $warungs->total() }} warung terbit. Aktifkan GPS untuk menyaring yang mengantar ke lokasimu.
                    @endif
                </p>
            </div>

            <div class="chip-row" aria-label="Urutan dan filter cepat">
                <a class="chip {{ (! $openOnly && ! $sort) ? 'is-active' : '' }}"
                   href="{{ request()->fullUrlWithQuery(['buka' => null, 'urut' => null, 'page' => null]) }}"
                   @if(! $openOnly && ! $sort) aria-pressed="true" @endif>Semua</a>
                <a class="chip {{ $openOnly ? 'is-active' : '' }}"
                   href="{{ request()->fullUrlWithQuery(['buka' => $openOnly ? null : 1, 'page' => null]) }}"
                   @if($openOnly) aria-pressed="true" @endif>Buka sekarang</a>
                <a class="chip {{ $sort === 'termurah' ? 'is-active' : '' }}"
                   href="{{ request()->fullUrlWithQuery(['urut' => $sort === 'termurah' ? null : 'termurah', 'page' => null]) }}"
                   @if($sort === 'termurah') aria-pressed="true" @endif>Termurah</a>
                @if($search || $categorySlug || $deliveryType || $openOnly || $sort)
                    <a class="chip" href="{{ route('home', ['lat' => request('lat'), 'lng' => request('lng')]) }}">Reset filter</a>
                @endif
            </div>
        </div>

        @if($warungs->isEmpty())
            <div class="panel p-8">
                <h2 class="display text-xl">Belum ada warung yang cocok</h2>
                <p class="lede mt-2">
                    @if($openOnly)
                        Tidak ada warung yang sedang buka dan mengantar saat ini. Matikan filter "Buka sekarang" untuk melihat semua warung, termasuk yang tutup.
                    @elseif($hasPoint && ! $area)
                        Koordinat GPS-mu berada di luar wilayah layanan Warunghub. Coba lagi saat berada di area pilot.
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
                    <a href="{{ route('home') }}" class="btn btn-ghost">Reset ke direktori awal</a>
                    <a href="{{ route('rekomendasi') }}" class="btn btn-ghost">Cari sesuai budget</a>
                </div>
            </div>
        @else
            <ul class="warung-list">
                @foreach($warungs as $warung)
                    @php
                        $summary = $summaries[$warung->id];
                        $link = route('warung.show', ['slug' => $warung->slug]);
                    @endphp
                    <li>
                        <article class="warung-row" aria-labelledby="warung-{{ $warung->id }}">
                            <a href="{{ $link }}" class="warung-thumb" tabindex="-1" aria-hidden="true">
                                @if($warung->photo)
                                    <img src="{{ asset('storage/'.$warung->photo) }}" alt="" width="640" height="480" loading="lazy" decoding="async">
                                @else
                                    <span class="thumb-initial">{{ mb_strtoupper(mb_substr($warung->name, 0, 1)) }}</span>
                                @endif
                            </a>

                            <div class="warung-main">
                                <div class="warung-tags flex flex-wrap items-center gap-1">
                                    <span class="tag tag-{{ $summary['status_tone'] }}">{{ $summary['status_label'] }}</span>
                                    @foreach($warung->categories as $category)
                                        <span class="tag">{{ $category->name }}</span>
                                    @endforeach
                                </div>

                                <h2 class="warung-name mt-1.5" id="warung-{{ $warung->id }}">
                                    <a href="{{ $link }}">{{ $warung->name }}</a>
                                </h2>
                                <p class="warung-address meta mt-1">{{ $warung->address }}</p>
                                <p class="warung-schedule meta mt-0.5">
                                    {{ $summary['today_label'] }}
                                    @if($summary['last_confirmed'])
                                        &middot; menu dikonfirmasi {{ $summary['last_confirmed']->format('H:i') }}
                                    @endif
                                </p>

                                <div class="warung-facts">
                                    @if($summary['price_from'])
                                        <span class="warung-price">Mulai Rp{{ number_format($summary['price_from'], 0, ',', '.') }}</span>
                                    @else
                                        <span class="fact">Menu belum dikonfirmasi</span>
                                    @endif

                                    <span class="fact">
                                        @if($summary['available_count'] > 0)
                                            <strong>{{ $summary['available_count'] }}</strong> menu tersedia
                                        @else
                                            <strong>{{ $summary['sold_out_count'] }}</strong> sedang habis
                                        @endif
                                    </span>

                                    <span class="fact fact-delivery">
                                        <span class="fact-k">Antar</span>
                                        <strong>{{ $summary['delivery_label'] ?? 'Belum ada layanan' }}</strong>
                                    </span>

                                    <span class="fact fact-fee">{{ $summary['fee_label'] ?? 'Ongkir belum dikonfirmasi' }}</span>
                                </div>
                            </div>

                            <div class="warung-side">
                                <a href="{{ $link }}" class="btn btn-primary">Lihat menu</a>
                                @if($summary['is_open'])
                                    <a href="{{ $link.'#pesan' }}" class="btn btn-ghost">Pesan</a>
                                @elseif($summary['next_open'])
                                    <span class="btn btn-ghost" aria-disabled="true">{{ $summary['next_open'] }}</span>
                                @endif
                            </div>

                            <span class="warung-chevron" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m9 6 6 6-6 6"/>
                                </svg>
                            </span>
                        </article>
                    </li>
                @endforeach
            </ul>

            @if($warungs->hasPages())
                <nav aria-label="Navigasi halaman" class="mt-6 flex items-center justify-between gap-3">
                    @if($warungs->onFirstPage())
                        <span class="btn btn-ghost" aria-disabled="true">Halaman sebelumnya</span>
                    @else
                        <a href="{{ $warungs->previousPageUrl() }}" class="btn btn-ghost" rel="prev">Halaman sebelumnya</a>
                    @endif

                    <p class="meta">Halaman {{ $warungs->currentPage() }} dari {{ $warungs->lastPage() }}</p>

                    @if($warungs->hasMorePages())
                        <a href="{{ $warungs->nextPageUrl() }}" class="btn btn-ghost" rel="next">Halaman berikutnya</a>
                    @else
                        <span class="btn btn-ghost" aria-disabled="true">Halaman berikutnya</span>
                    @endif
                </nav>
            @endif
        @endif
    </section>
</x-public-layout>
