<x-admin-layout title="Analitik - Admin Warunghub">
    <header class="pb-6">
        <p class="eyebrow">Event analitik</p>
        <h1 class="display mt-2 text-3xl">Analitik 90 hari terakhir</h1>
        <p class="lede mt-2">Hanya nama event, sesi anonim, warung atau titik publik, bucket budget, jumlah orang, dan kode alasan. Tidak ada isi pesan atau nomor pelanggan.</p>
    </header>

    @php
        $labels = [
            'search_submitted' => 'Pencarian dikirim',
            'filter_applied' => 'Filter dipakai',
            'recommendation_requested' => 'Rekomendasi diminta',
            'recommendation_shown' => 'Rekomendasi tampil',
            'no_match' => 'Tanpa hasil',
            'warung_viewed' => 'Detail warung dibuka',
            'whatsapp_clicked' => 'WhatsApp diklik',
        ];
    @endphp

    <section>
        <ul class="card-grid fixed-2">
            @foreach($labels as $name => $label)
                <li>
                    <p class="eyebrow">{{ $label }}</p>
                    <p class="money mt-2 text-2xl">{{ $totals[$name] ?? 0 }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-8 grid gap-6 lg:grid-cols-2">
        <div class="panel p-5">
            <h2 class="display text-xl pb-2">Rasio kontak</h2>
            @if($contactRate === null)
                <p class="lede">Belum ada sesi detail atau rekomendasi untuk dihitung.</p>
            @else
                <p class="money text-3xl">{{ $contactRate }}%</p>
                <p class="meta mt-1">Sesi yang membuka WhatsApp dibagi sesi detail atau rekomendasi. Klik bukan bukti pesanan berhasil.</p>
            @endif
        </div>

        <div class="panel p-5">
            <h2 class="display text-xl pb-2">Alasan tanpa hasil</h2>
            @if($reasonTotals->isEmpty())
                <p class="lede">Belum ada event tanpa hasil.</p>
            @else
                <dl>
                    @foreach($reasonTotals as $reason => $count)
                        <div class="data-row">
                            <dt>{{ $reason ?: 'tanpa kode' }}</dt>
                            <dd>{{ $count }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </section>

    <section class="mt-8 panel p-5">
        <h2 class="display text-xl pb-2">Sebaran bucket budget</h2>
        @if($bucketTotals->isEmpty())
            <p class="lede">Belum ada permintaan rekomendasi dengan budget.</p>
        @else
            <dl>
                @foreach($bucketTotals as $bucket => $count)
                    <div class="data-row">
                        <dt>Rp{{ number_format((int) $bucket, 0, ',', '.') }} sampai Rp{{ number_format((int) $bucket + 10000, 0, ',', '.') }}</dt>
                        <dd>{{ $count }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </section>

    <section class="mt-8 panel p-5">
        <h2 class="display text-xl pb-2">Aktivitas harian</h2>
        @if($daily->isEmpty())
            <p class="lede">Belum ada event tercatat.</p>
        @else
            <dl>
                @foreach($daily as $date => $count)
                    <div class="data-row">
                        <dt>{{ $date }}</dt>
                        <dd>{{ $count }} event</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </section>
</x-admin-layout>
