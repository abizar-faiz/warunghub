<x-public-layout :title="$warung->name.' - Warunghub'">
    @php
        $typeLabels = [
            'paket' => 'Paket satu orang',
            'nasi' => 'Nasi',
            'lauk' => 'Lauk',
            'minuman' => 'Minuman',
            'camilan' => 'Camilan',
        ];
        $rule = $summary['rule'];
        $menuIndex = [];
        foreach ($menuRows as $rows) {
            foreach ($rows as $row) {
                $menuIndex[$row['menu']->id] = [
                    'id' => $row['menu']->id,
                    'name' => $row['menu']->name,
                    'price' => $row['menu']->price,
                    'type' => $row['menu']->menu_type,
                    'status' => $row['status'],
                ];
            }
        }

        $ruleConfig = $rule ? [
            'minimum' => (int) $rule->minimum_subtotal,
            'fee_type' => $rule->delivery_fee_type,
            'fee' => (int) $rule->delivery_fee,
            'packaging' => (int) $rule->packaging_fee_per_person,
            'packaging_known' => $rule->packagingFeeKnown(),
            'order_fee' => (int) $rule->order_fee,
            'order_fee_known' => $rule->orderFeeKnown(),
            'fees_known' => $rule->feesKnown(),
        ] : null;
    @endphp

    <article class="wrap py-6">
        <nav aria-label="Breadcrumb" class="mb-4">
            <a href="{{ route('home', request()->only(['search', 'kategori', 'delivery', 'buka', 'urut', 'page'])) }}" class="btn btn-quiet">&larr; Kembali ke daftar</a>
        </nav>

        <header class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr] lg:items-start">
            <div>
                <div class="flex flex-wrap items-center gap-1">
                    <span class="tag tag-{{ $summary['status_tone'] }}">{{ $summary['status_label'] }}</span>
                    @foreach($warung->categories as $category)
                        <span class="tag">{{ $category->name }}</span>
                    @endforeach
                </div>

                <h1 class="display mt-3 text-3xl sm:text-4xl">{{ $warung->name }}</h1>
                <p class="lede mt-2">{{ $warung->description }}</p>

                <dl class="mt-4 max-w-lg">
                    <div class="data-row">
                        <dt>Jam hari ini</dt>
                        <dd>{{ $summary['today_label'] }}</dd>
                    </div>
                    <div class="data-row">
                        <dt>Pengantaran</dt>
                        <dd>{{ $summary['delivery_label'] ?? 'Belum ada layanan terkonfirmasi' }}</dd>
                    </div>
                    <div class="data-row">
                        <dt>Ongkir dan minimum</dt>
                        <dd>
                            {{ $summary['fee_label'] ?? 'Ongkir perlu konfirmasi' }}
                            @if($rule)
                                &middot; min. Rp{{ number_format($rule->minimum_subtotal, 0, ',', '.') }}
                            @endif
                        </dd>
                    </div>
                    <div class="data-row">
                        <dt>Alamat</dt>
                        <dd>{{ $warung->address }}</dd>
                    </div>
                    <div class="data-row">
                        <dt>WhatsApp</dt>
                        <dd>+{{ $warung->whatsapp }}</dd>
                    </div>
                </dl>

                @if(! $summary['is_open'])
                    <div class="notice notice-warn mt-4" role="status">
                        <p class="font-bold">Warung sedang tutup.</p>
                        <p class="mt-1">
                            {{ $summary['next_open'] ?? 'Jadwal buka belum tersedia.' }}.
                            Kamu masih bisa menanyakan ketersediaan lewat WhatsApp.
                        </p>
                    </div>
                @endif
            </div>

            <div>
                @if($warung->photo)
                    <img class="photo" src="{{ asset('storage/'.$warung->photo) }}" alt="Foto {{ $warung->name }}" width="640" height="360">
                @else
                    <a class="btn btn-ghost" href="#menu-hari-ini">Lihat menu hari ini ↓</a>
                @endif
            </div>
        </header>

        <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <div>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="menu-hari-ini" class="display text-2xl">Menu hari ini</h2>
                    <p class="meta">Status dari konfirmasi terakhir warung</p>
                </div>

                @if($menuRows->isEmpty())
                    <div class="notice notice-warn mt-4">
                        Warung belum menambahkan menu aktif. Tanyakan menu hari ini lewat WhatsApp.
                    </div>
                @else
                    @if($menuRows->count() > 1)
                        <nav class="menu-index" aria-label="Lompat ke jenis menu">
                            @foreach($menuRows->keys() as $type)
                                <a class="chip" href="#group-{{ $type }}">{{ $typeLabels[$type] ?? ucfirst($type) }}</a>
                            @endforeach
                        </nav>
                    @endif
                    @foreach($menuRows as $type => $rows)
                        <section class="menu-group" aria-labelledby="group-{{ $type }}">
                            <div class="menu-group-head">
                                <h3 class="font-extrabold" id="group-{{ $type }}">{{ $typeLabels[$type] ?? ucfirst($type) }}</h3>
                                <p class="meta">{{ $rows->count() }} menu</p>
                            </div>

                            @foreach($rows as $row)
                                @php $menu = $row['menu']; @endphp
                                <div class="menu-item" id="menu-{{ $menu->id }}" data-menu-id="{{ $menu->id }}" data-unavailable="{{ $row['status'] === 'tersedia' ? 'false' : 'true' }}">
                                    <div>
                                        <div class="flex flex-wrap items-baseline gap-2">
                                            <h4 class="font-bold">{{ $menu->name }}</h4>
                                            @if($row['status'] === 'tersedia')
                                                <span class="tag tag-ok">Tersedia</span>
                                            @elseif($row['status'] === 'habis')
                                                <span class="tag tag-bad">Habis</span>
                                            @else
                                                <span class="tag tag-warn">Belum diperbarui</span>
                                            @endif
                                        </div>
                                        <p class="meta mt-1">{{ $menu->description ?: 'Tanpa deskripsi' }} &middot; {{ $menu->portion_size ?: 'Porsi standar' }}</p>
                                        @if($row['record'])
                                            <p class="meta mt-1">
                                                Dikonfirmasi {{ $row['record']->confirmed_at->format('H:i') }}, berlaku sampai {{ $row['record']->valid_until->format('H:i') }}
                                            </p>
                                        @else
                                            <p class="meta mt-1">Belum ada konfirmasi berlaku hari ini</p>
                                        @endif
                                    </div>

                                    <div class="flex flex-col items-end gap-2">
                                        <p class="money">Rp{{ number_format($menu->price, 0, ',', '.') }}</p>
                                        <div class="stepper" role="group" aria-label="Jumlah {{ $menu->name }}">
                                            <button type="button" data-step="-1" aria-label="Kurangi {{ $menu->name }}" disabled>-</button>
                                            <output data-qty="0">0</output>
                                            <button type="button" data-step="1" aria-label="Tambah {{ $menu->name }}" @disabled($row['status'] !== 'tersedia' || ! $summary['is_open'])>+</button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                @endif

                <div class="detail-disclosures">
                    <details>
                        <summary>Ketentuan biaya dan ongkir</summary>
                        <div class="pt-2">
                            @if($servingRules->isEmpty())
                                <p class="lede">Belum ada layanan terkonfirmasi. Hubungi warung untuk menanyakan cakupan antar.</p>
                            @else
                                <ul class="card-grid fixed-2">
                                    @foreach($servingRules as $servingRule)
                                        <li>
                                            <h4 class="font-extrabold">{{ $servingRule->delivery_type === 'mandiri' ? 'Kurir warung' : 'Pihak ketiga' }}</h4>
                                            <p class="meta mt-1">Cakupan {{ $servingRule->location?->label() ?? 'wilayah' }}</p>
                                            <dl class="mt-2">
                                                <div class="data-row">
                                                    <dt>Minimum pembelian</dt>
                                                    <dd>Rp{{ number_format($servingRule->minimum_subtotal, 0, ',', '.') }}</dd>
                                                </div>
                                                <div class="data-row">
                                                    <dt>Ongkir</dt>
                                                    <dd>
                                                        @if($servingRule->delivery_fee_type === 'free')
                                                            Gratis
                                                        @elseif($servingRule->delivery_fee_type === 'fixed')
                                                            Rp{{ number_format($servingRule->delivery_fee, 0, ',', '.') }}
                                                        @else
                                                            Perlu konfirmasi
                                                        @endif
                                                    </dd>
                                                </div>
                                                <div class="data-row">
                                                    <dt>Kemasan per orang</dt>
                                                    <dd>{{ $servingRule->packagingFeeKnown() ? 'Rp'.number_format($servingRule->packaging_fee_per_person, 0, ',', '.') : 'Perlu konfirmasi' }}</dd>
                                                </div>
                                                <div class="data-row">
                                                    <dt>Biaya per pesanan</dt>
                                                    <dd>{{ $servingRule->orderFeeKnown() ? 'Rp'.number_format($servingRule->order_fee, 0, ',', '.') : 'Perlu konfirmasi' }}</dd>
                                                </div>
                                                <div class="data-row">
                                                    <dt>Tarif diverifikasi</dt>
                                                    <dd>{{ $servingRule->verified_at ? $servingRule->verified_at->format('d M Y') : 'Belum diverifikasi' }}</dd>
                                                </div>
                                            </dl>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </details>

                    <details>
                        <summary>Jadwal operasional tujuh hari</summary>
                        <ul class="card-grid fixed-2 mt-2">
                            @foreach($warung->operatingHours as $hour)
                                <li>
                                    <p class="text-sm font-bold">{{ $hour->dayLabel() }}</p>
                                    @if($hour->is_closed)
                                        <p class="meta" style="color: var(--bad)">Tutup</p>
                                    @else
                                        <p class="meta">{{ $hour->is_24h ? 'Buka 24 jam' : substr($hour->open_time, 0, 5).' - '.substr($hour->close_time, 0, 5) }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if($warung->scheduleExceptions->isNotEmpty())
                            <div class="mt-3">
                                <h4 class="eyebrow">Pengecualian jadwal</h4>
                                <ul class="mt-1">
                                    @foreach($warung->scheduleExceptions as $exception)
                                        <li class="meta">
                                            {{ $exception->date->format('d M Y') }}:
                                            {{ $exception->is_closed ? 'tutup' : substr($exception->open_time, 0, 5).' - '.substr($exception->close_time, 0, 5) }}
                                            @if($exception->note) ({{ $exception->note }}) @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </details>
                </div>
            </div>

            <aside class="order-panel order-panel--desktop" id="pesan" tabindex="-1" aria-labelledby="pesan-judul">
                <h2 id="pesan-judul">Pesananmu</h2>

                <div class="order-lines" id="orderLines">
                    <p class="order-empty">Belum ada menu dipilih. Tambahkan dengan tombol + di daftar menu.</p>
                </div>

                <div data-gps-scope="navigate" data-gps-url="{{ request()->url() }}">
                    <span class="field-label">Tujuan pengantaran</span>
                    @if($point)
                        <p class="font-semibold">{{ $point }}</p>
                        <p class="meta">Titik GPS persismu{{ $area ? ', wilayah '.$area->label() : ', di luar wilayah layanan' }}</p>
                    @else
                        <p class="font-semibold" style="color: var(--bad)">Lokasi belum diketahui</p>
                        <p class="meta">Pesan tetap bisa dikirim, tapi tulis titik antar di catatan agar warung tahu tujuannya.</p>
                    @endif
                    <button type="button" class="btn btn-ghost mt-2" data-gps-button>
                        {{ $point ? 'Perbarui lokasi GPS' : 'Pakai GPS saya' }}
                    </button>
                    <p class="meta mt-1" data-gps-status role="status"></p>
                </div>

                <div>
                    <label class="field-label" for="orderPeople">Jumlah orang</label>
                    <input class="field" type="number" id="orderPeople" min="1" max="10" value="1" inputmode="numeric">
                </div>

                <div>
                    <label class="field-label" for="orderTime">Waktu layanan</label>
                    <select class="field" id="orderTime">
                        @foreach($slots as $slot)
                            <option value="{{ $slot }}" @selected($slot === ($slots[0] ?? null))>{{ $slot }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="field-label" for="orderNote">Catatan untuk warung (opsional)</label>
                    <input class="field" id="orderNote" placeholder="Contoh: tanpa sambal, nasi setengah">
                </div>

                <div class="order-lines" aria-live="polite">
                    <div class="order-line"><span>Subtotal</span><span class="money" id="orderSubtotal">Rp0</span></div>
                    <div class="order-line"><span>Ongkir</span><span id="orderFee">{{ $summary['fee_label'] ?? 'Perlu konfirmasi' }}</span></div>
                    <div class="order-line"><span>Estimasi</span><span class="money" id="orderTotal" aria-live="polite">Rp0</span></div>
                </div>

                <p class="meta" id="orderNotice">
                    @if($summary['is_open'])
                        Total estimasi, bukan harga final. Konfirmasi ketersediaan dan biaya dilakukan di WhatsApp.
                    @else
                        Warung tutup. Kamu bisa mengirim pertanyaan ketersediaan.
                    @endif
                </p>

                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary" id="waOpen" data-open="{{ $summary['is_open'] ? '1' : '0' }}">
                        {{ $summary['is_open'] ? 'Buka WhatsApp' : 'Tanya ketersediaan' }}
                    </button>
                    <button type="button" class="btn btn-ghost" id="waCopy">Salin nomor</button>
                </div>

                <p class="meta" id="waStatus" role="status"></p>
            </aside>
        </div>
    </article>

    <div class="sticky-cta" aria-hidden="false">
        <div>
            <p class="meta" id="stickyLabel">Total estimasi</p>
            <p class="money text-base" id="stickyTotal">Rp0</p>
        </div>
        <a class="btn btn-primary" href="#pesan">Cek pesanan</a>
    </div>

    <script>
        (function () {
            document.body.classList.add('has-sticky-cta');

            const menus = @json($menuIndex);
            const phone = @json($warung->whatsapp);
            const warungName = @json($warung->name);
            const warungId = @json($warung->id);
            const pointLabel = @json($point);
            const areaId = @json($area?->id);
            const rule = @json($ruleConfig);

            const state = {};
            const linesEl = document.getElementById('orderLines');
            const subtotalEl = document.getElementById('orderSubtotal');
            const totalEl = document.getElementById('orderTotal');
            const stickyEl = document.getElementById('stickyTotal');
            const feeEl = document.getElementById('orderFee');
            const noticeEl = document.getElementById('orderNotice');
            const statusEl = document.getElementById('waStatus');
            const isOpen = document.getElementById('waOpen').dataset.open === '1';

            const rupiah = (value) => 'Rp' + Number(value).toLocaleString('id-ID');

            function peopleCount() {
                const input = document.getElementById('orderPeople');
                const people = Number(input.value || 1);
                return Math.max(1, Math.min(10, people || 1));
            }

            function render() {
                const chosen = Object.keys(state).filter((id) => state[id] > 0);
                const subtotal = chosen.reduce((sum, id) => sum + menus[id].price * state[id], 0);

                linesEl.replaceChildren();
                if (chosen.length === 0) {
                    linesEl.innerHTML = '<p class="order-empty">Belum ada menu dipilih. Tambahkan dengan tombol + di daftar menu.</p>';
                } else {
                    chosen.forEach(function (id) {
                        const menu = menus[id];
                        const row = document.createElement('div');
                        row.className = 'order-line';
                        const name = document.createElement('span');
                        name.textContent = state[id] + ' × ' + menu.name;
                        const cost = document.createElement('span');
                        cost.className = 'money';
                        cost.textContent = rupiah(menu.price * state[id]);
                        row.append(name, cost);
                        linesEl.append(row);
                    });
                }

                const people = peopleCount();
                let known = subtotal;
                if (rule) {
                    known += rule.fee_type === 'fixed' ? rule.fee : 0;
                    known += rule.packaging_known ? rule.packaging * people : 0;
                    known += rule.order_fee_known ? rule.order_fee : 0;
                }

                subtotalEl.textContent = rupiah(subtotal);
                totalEl.textContent = subtotal > 0 ? rupiah(known) : rupiah(0);
                stickyEl.textContent = subtotal > 0 ? rupiah(known) : rupiah(0);
                document.querySelector('.sticky-cta').classList.toggle('is-visible', subtotal > 0);

                if (rule) {
                    const missing = [];
                    if (rule.fee_type === 'confirm') missing.push('ongkir');
                    if (! rule.packaging_known) missing.push('kemasan');
                    if (! rule.order_fee_known) missing.push('biaya pesanan');
                    feeEl.textContent = missing.length ? 'Perlu konfirmasi: ' + missing.join(', ') : (rule.fee_type === 'free' ? 'Gratis' : rupiah(rule.fee));
                }

                const belowMinimum = rule && subtotal > 0 && subtotal < rule.minimum;

                noticeEl.textContent = belowMinimum
                    ? 'Minimum pembelian ' + rupiah(rule.minimum) + '. Tambah ' + rupiah(rule.minimum - subtotal) + ' lagi.'
                    : (isOpen
                        ? 'Total estimasi, bukan harga final. Konfirmasi ketersediaan dan biaya dilakukan di WhatsApp.'
                        : 'Warung tutup. Kamu bisa mengirim pertanyaan ketersediaan.');

                document.getElementById('waOpen').disabled = isOpen && (subtotal === 0 || belowMinimum);
                document.getElementById('stickyLabel').textContent = belowMinimum
                    ? 'Kurang ' + rupiah(rule.minimum - subtotal)
                    : 'Total estimasi';
            }

            function step(menuId, delta) {
                const menu = menus[menuId];
                if (! menu || menu.status !== 'tersedia' || ! isOpen) {
                    return;
                }
                state[menuId] = Math.max(0, Math.min(20, (state[menuId] || 0) + delta));
                document.querySelector('[data-menu-id="' + menuId + '"] output').textContent = state[menuId];
                document.querySelector('[data-menu-id="' + menuId + '"] [data-step="-1"]').disabled = state[menuId] === 0;
                document.querySelector('[data-menu-id="' + menuId + '"] [data-step="1"]').disabled = state[menuId] >= 20;
                render();
            }

            document.querySelectorAll('.menu-item').forEach(function (row) {
                const id = row.dataset.menuId;
                row.querySelectorAll('[data-step]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        step(id, Number(button.dataset.step));
                    });
                });
            });

            function composeMessage() {
                const time = document.getElementById('orderTime');
                const note = document.getElementById('orderNote').value.trim();
                const chosen = Object.keys(state).filter((id) => state[id] > 0);

                if (! isOpen) {
                    return [
                        'Halo *' + warungName + '*, saya menemukan warung Anda di *Warunghub*.',
                        warungName + ' sedang tutup menurut jadwal. Saya ingin menanyakan ketersediaan dan jam buka hari ini.',
                        note ? 'Catatan: ' + note : '',
                    ].filter(Boolean).join('\n');
                }

                const lines = [
                    'Halo *' + warungName + '*, saya menemukan warung Anda di *Warunghub*.',
                    'Saya ingin memesan:',
                ];

                chosen.forEach(function (id) {
                    lines.push('- ' + state[id] + 'x ' + menus[id].name + ' (@ ' + rupiah(menus[id].price) + ')');
                });

                lines.push('- Tujuan pengantaran: ' + (pointLabel || 'tulis di catatan'));
                lines.push('- Jumlah orang: ' + peopleCount());
                lines.push('- Waktu layanan: hari ini ' + (time.value || '-'));

                if (totalEl.textContent) {
                    lines.push('- Total estimasi: ' + totalEl.textContent);
                }

                if (rule && ! rule.fees_known) {
                    lines.push('- Ongkir atau biaya tambahan belum pasti, mohon dikonfirmasi.');
                }

                if (note) {
                    lines.push('- Catatan: ' + note);
                }

                lines.push('Apakah menu tersedia dan biaya ini benar? Terima kasih!');

                return lines.join('\n');
            }

            function openWhatsApp() {
                const message = encodeURIComponent(composeMessage());
                window.open('https://wa.me/' + phone + '?text=' + message, '_blank', 'noopener');

                fetch(@json(route('analitik.whatsapp')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ warung: warungId, area: areaId }),
                }).catch(function () {});
            }

            function copyPhone() {
                navigator.clipboard.writeText('+' + phone)
                    .then(function () { statusEl.textContent = 'Nomor +' + phone + ' disalin.'; })
                    .catch(function () { statusEl.textContent = 'Peramban memblokir penyalinan. Salin manual: +' + phone; });
            }

            document.getElementById('waOpen').addEventListener('click', openWhatsApp);
            document.getElementById('waCopy').addEventListener('click', copyPhone);
            document.getElementById('orderPeople').addEventListener('input', render);

            render();
        })();
    </script>
</x-public-layout>
