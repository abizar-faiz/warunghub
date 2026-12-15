<x-public-layout title="Pilih Budget - Warunghub">
    <section class="rule">
        <div class="wrap py-10">
            <p class="eyebrow">Rekomendasi budget</p>
            <h1 class="display mt-3 text-4xl">Pilih budget</h1>
            <p class="lede mt-3">
                Masukkan budget untuk semua orang. GPS membantu kami mencari warung yang bisa mengantar ke tempatmu.
            </p>

            <form method="GET" action="{{ route('rekomendasi') }}#hasil" id="form-rekomendasi" class="panel mt-6 p-4" aria-label="Form rekomendasi budget">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="field-label" for="budget">Budget total (Rp)</label>
                        <input class="field" type="number" id="budget" name="budget" min="500" step="500" inputmode="numeric"
                            value="{{ $input['budget'] }}" placeholder="20000"
                            @if(isset($errors['budget'])) aria-invalid="true" aria-describedby="budget-error" @endif>
                        @isset($errors['budget'])
                            <p class="field-error" id="budget-error">{{ $errors['budget'] }}</p>
                        @endisset
                        <div class="chip-row mt-2" aria-label="Pilihan budget cepat">
                            @foreach([10000, 15000, 20000, 30000, 50000] as $preset)
                                <button type="button" class="chip {{ (string) $input['budget'] === (string) $preset ? 'is-active' : '' }}"
                                    data-budget="{{ $preset }}"
                                    @if((string) $input['budget'] === (string) $preset) aria-pressed="true" @endif>
                                    {{ $preset / 1000 }}rb
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="field-label" for="people">Jumlah orang</label>
                        <select class="field" id="people" name="people"
                            @if(isset($errors['people'])) aria-invalid="true" aria-describedby="people-error" @endif>
                            <option value="">Pilih jumlah</option>
                            @for($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}" @selected((string) ($input['people'] ?? 1) === (string) $i)>{{ $i }} orang</option>
                            @endfor
                        </select>
                        <p id="per-person" class="meta mt-2" role="status"></p>
                        @isset($errors['people'])
                            <p class="field-error" id="people-error">{{ $errors['people'] }}</p>
                        @endisset
                    </div>

                    <div data-gps-scope="navigate" data-gps-url="{{ route('rekomendasi') }}">
                        <span class="field-label">Lokasi pengantaran</span>
                        <div class="panel p-3" style="background-color: var(--surface-muted); border-color: var(--line);">
                            @if($point)
                                <p class="font-semibold">{{ $area?->label() ?? $point }}</p>
                                <p class="meta mt-1">
                                    @if($area)
                                        Lokasi GPS terdeteksi.
                                    @else
                                        Titik GPS persis, tetapi belum ada wilayah layanan yang memuatnya.
                                    @endif
                                </p>
                            @else
                                <p class="font-semibold">Lokasi belum diketahui</p>
                                <p class="meta mt-1">Aktifkan GPS agar sistem mencocokkan koordinatmu ke wilayah layanan.</p>
                            @endif
                            <button type="button" class="btn btn-ghost mt-2" data-gps-button>
                                {{ $point ? 'Perbarui lokasi GPS' : 'Pakai GPS saya' }}
                            </button>
                            <p class="meta mt-1" data-gps-status role="status"></p>
                        </div>
                        @isset($errors['lokasi'])
                            <p class="field-error" id="tujuan-error">{{ $errors['lokasi'] }}</p>
                        @endisset
                    </div>

                    <div>
                        <label class="field-label" for="waktu">Waktu layanan hari ini</label>
                        <select class="field" id="waktu" name="waktu"
                            @if(isset($errors['waktu'])) aria-invalid="true" aria-describedby="waktu-error" @endif>
                            <option value="">Pilih waktu</option>
                            @foreach($slots as $slot)
                                <option value="{{ $slot }}" @selected($input['waktu'] === $slot)>{{ $slot }}</option>
                            @endforeach
                        </select>
                        @isset($errors['waktu'])
                            <p class="field-error" id="waktu-error">{{ $errors['waktu'] }}</p>
                        @endisset
                        @if(empty($slots))
                            <p class="field-error">Tidak ada slot tersisa hari ini. Coba lagi besok.</p>
                        @endif
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="submit" class="btn btn-primary" data-loading-label="Menghitung..." @disabled(empty($slots))>Hitung rekomendasi</button>
                    <a href="{{ route('home') }}" class="btn btn-ghost">Lihat direktori saja</a>
                </div>
            </form>
        </div>
    </section>

    @if($hasSearched && $results)
        @php
            $verified = $results['verified'];
            $unconfirmed = $results['unconfirmed'];
            $aboveBudget = $results['aboveBudget'];
            $isEmpty = $verified->isEmpty() && $unconfirmed->isEmpty();
        @endphp

        <section class="wrap py-10" id="hasil">
            <div class="flex flex-wrap items-baseline justify-between gap-3 pb-4">
                <h2 class="display text-2xl">
                    {{ $verified->count() + $unconfirmed->count() }} pilihan cocok
                </h2>
                <div class="flex flex-wrap items-center gap-3">
                    <p class="meta">Budget Rp{{ number_format((int) $input['budget'], 0, ',', '.') }} untuk {{ $input['people'] }} orang, waktu {{ $input['waktu'] }}</p>
                    <a href="#form-rekomendasi" class="chip">Ubah pencarian</a>
                </div>
            </div>

            @if($isEmpty)
                <div class="panel p-6">
                    <h3 class="display text-xl">Belum ada pilihan yang memenuhi semua syarat</h3>
                    <ul class="mt-3 space-y-1 text-sm" style="color: var(--ink-soft)">
                        @foreach($results['emptyReasons'] as $reason)
                            <li>{{ $reason }}</li>
                        @endforeach
                    </ul>

                    @if($aboveBudget->isNotEmpty())
                        <div class="mt-5">
                            <h4 class="eyebrow">Di atas budget</h4>
                            <ul class="mt-2 space-y-2">
                                @foreach($aboveBudget as $item)
                                    <li class="panel p-3">
                                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                                            <span class="font-bold">{{ $item['warung']->name }}</span>
                                            <span class="money">Rp{{ number_format($item['total'], 0, ',', '.') }}</span>
                                        </div>
                                        <p class="meta">{{ $item['menus']->pluck('name')->join(' + ') }} untuk {{ $input['people'] }} orang</p>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="meta mt-2">Ubah budget di atas kalau salah satu opsi ini masih masuk.</p>
                        </div>
                    @endif

                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('home') }}" class="btn btn-primary">Lihat direktori dan kontak warung</a>
                        <a href="{{ route('rekomendasi') }}" class="btn btn-ghost">Ubah pencarian</a>
                    </div>
                </div>
            @endif

            @if($verified->isNotEmpty())
                <div class="mt-2">
                    <h3 class="display text-xl pb-3">Sesuai budget, biaya lengkap</h3>
                    <ul class="space-y-4">
                        @foreach($verified as $index => $item)
                            <li class="panel p-5" data-result data-warung="{{ $item['warung']->slug }}" data-signature="{{ $payload['verified'][$index]['warung']['signature'] }}">
                                <div class="grid gap-5 lg:grid-cols-[1fr_20rem]">
                                    <div>
                                        <p class="eyebrow">{{ $item['warung']->name }}</p>
                                        <h4 class="mt-1 text-xl font-extrabold leading-tight">{{ $item['menus']->pluck('name')->join(' + ') }}</h4>
                                        <p class="meta mt-1">{{ $input['people'] }} porsi sama, {{ $item['rule']->delivery_type === 'mandiri' ? 'kurir warung' : 'pihak ketiga' }} ke {{ $item['rule']->location?->label() }}</p>

                                        <div class="mt-4">
                                            <h5 class="eyebrow">Alasan</h5>
                                            <ul class="mt-2 space-y-1 text-sm" style="color: var(--ink-soft)">
                                                <li>Total estimasi Rp{{ number_format($item['total'], 0, ',', '.') }}, sisa Rp{{ number_format($item['remaining'], 0, ',', '.') }} dari budget.</li>
                                                <li>Minimum pembelian Rp{{ number_format($item['rule']->minimum_subtotal, 0, ',', '.') }} terpenuhi dengan subtotal Rp{{ number_format($item['subtotal'], 0, ',', '.') }}.</li>
                                                <li>Jadwal buka dan jam antar mencakup {{ $input['waktu'] }}.</li>
                                                <li>Menu dikonfirmasi {{ $item['confirmation_time']->format('H:i') }}, tarif diverifikasi {{ $item['rule']->verified_at->format('d M Y') }}.</li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div>
                                        <dl>
                                            <div class="data-row">
                                                <dt>Subtotal {{ $input['people'] }} x Rp{{ number_format($item['per_person'], 0, ',', '.') }}</dt>
                                                <dd>Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</dd>
                                            </div>
                                            <div class="data-row">
                                                <dt>Ongkir sekali kirim</dt>
                                                <dd>Rp{{ number_format($item['delivery_fee'], 0, ',', '.') }}</dd>
                                            </div>
                                            <div class="data-row">
                                                <dt>Kemasan {{ $input['people'] }} orang</dt>
                                                <dd>Rp{{ number_format($item['packaging_total'], 0, ',', '.') }}</dd>
                                            </div>
                                            <div class="data-row">
                                                <dt>Biaya per pesanan</dt>
                                                <dd>Rp{{ number_format($item['order_fee'], 0, ',', '.') }}</dd>
                                            </div>
                                            <div class="data-row">
                                                <dt class="font-extrabold">Total estimasi</dt>
                                                <dd class="money text-base">Rp{{ number_format($item['total'], 0, ',', '.') }}</dd>
                                            </div>
                                        </dl>

                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <a href="{{ route('warung.show', $item['warung']->slug) }}" class="btn btn-ghost">Detail warung</a>
                                            <button type="button" class="btn btn-primary" data-wa-open>Pesan via WhatsApp</button>
                                        </div>
                                        <p class="field-error mt-2" data-wa-status role="alert" hidden></p>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($unconfirmed->isNotEmpty())
                <div class="mt-8">
                    <h3 class="display text-xl pb-1">Perlu konfirmasi biaya</h3>
                    <p class="meta pb-3">Subtotal makanan masih di dalam budget, tetapi ongkir atau biaya lain belum dipastikan. Opsi ini tidak diberi label sesuai budget.</p>
                    <ul class="space-y-3">
                        @foreach($unconfirmed as $item)
                            <li class="panel p-4" data-result data-warung="{{ $item['warung']->slug }}" data-signature="{{ $payload['unconfirmed'][$loop->index]['warung']['signature'] }}">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <div>
                                        <p class="eyebrow">{{ $item['warung']->name }}</p>
                                        <h4 class="mt-1 font-extrabold">{{ $item['menus']->pluck('name')->join(' + ') }}</h4>
                                        <p class="meta">Biaya belum pasti: {{ $item['rule']->feesKnown() ? 'tarif belum diverifikasi' : 'ongkir atau biaya lain belum dikonfirmasi' }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="money text-lg">Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</p>
                                        <p class="meta">subtotal makanan</p>
                                    </div>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a href="{{ route('warung.show', $item['warung']->slug) }}" class="btn btn-ghost">Detail warung</a>
                                    <button type="button" class="btn btn-primary" data-wa-open>Konfirmasi biaya via WhatsApp</button>
                                </div>
                                <p class="field-error mt-2" data-wa-status role="alert" hidden></p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @elseif($hasSearched && ! empty($errors))
        <section class="wrap py-10" id="hasil">
            <div class="panel p-6" role="alert">
                <h2 class="display text-xl">Input belum lengkap</h2>
                <p class="lede mt-2">Periksa kolom yang ditandai, lalu hitung ulang rekomendasi.</p>
                <a class="btn btn-ghost mt-3" href="#form-rekomendasi">Perbaiki isian</a>
            </div>
        </section>
    @endif

    <script>
        (function () {
            const budgetField = document.getElementById('budget');
            const peopleField = document.getElementById('people');
            const presets = document.querySelectorAll('[data-budget]');
            function updateBudget() {
                const amount = Number(budgetField.value);
                const count = Number(peopleField.value);
                document.getElementById('per-person').textContent = count > 1 && amount > 0
                    ? 'Maks. Rp' + Math.floor(amount / count).toLocaleString('id-ID') + ' per orang termasuk biaya antar'
                    : '';
                presets.forEach(chip => {
                    const active = chip.dataset.budget === budgetField.value;
                    chip.classList.toggle('is-active', active);
                    chip.setAttribute('aria-pressed', String(active));
                });
            }
            presets.forEach(chip => chip.addEventListener('click', () => {
                budgetField.value = chip.dataset.budget;
                updateBudget();
            }));
            budgetField.addEventListener('input', updateBudget);
            peopleField.addEventListener('change', updateBudget);
            updateBudget();

            const payload = @json($payload);
            const input = @json($input);
            const areaId = @json($area?->id);
            const allItems = [].concat(payload?.verified || [], payload?.unconfirmed || []);

            function setStatus(card, message) {
                const status = card.querySelector('[data-wa-status]');

                if (! status) {
                    return;
                }

                status.textContent = message;
                status.hidden = message === '';
            }

            document.querySelectorAll('[data-wa-open]').forEach(function (button) {
                button.addEventListener('click', async function () {
                    const card = button.closest('[data-result]');
                    const slug = card.dataset.warung;
                    const signature = card.dataset.signature;
                    const item = allItems.find(function (row) { return row.warung.slug === slug && row.warung.signature === signature; });

                    if (!item) {
                        return;
                    }

                    const defaultLabel = button.textContent;
                    button.disabled = true;
                    button.textContent = 'Memeriksa data...';
                    setStatus(card, '');

                    let check;

                    try {
                        const response = await fetch(@json(route('rekomendasi.cek')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ warung: item.warung.id, signature: signature }),
                        });
                        check = await response.json();
                    } catch (error) {
                        check = { ok: false, message: 'Koneksi gagal saat memeriksa data. Coba lagi.' };
                    }

                    button.disabled = false;
                    button.textContent = defaultLabel;

                    if (!check.ok) {
                        setStatus(card, check.message || 'Data warung berubah sejak hasil ditampilkan. Muat ulang halaman rekomendasi sebelum memesan.');
                        return;
                    }

                    const lines = [
                        'Halo *' + item.warung.name + '*, saya menemukan rekomendasi di *Warunghub*.',
                        'Saya ingin memesan:',
                    ];
                    item.menus.forEach(function (menu) {
                        lines.push('- ' + input.people + 'x ' + menu.name + ' (@ Rp' + menu.price.toLocaleString('id-ID') + ')');
                    });
                    lines.push('- Tujuan pengantaran: ' + (item.rule.target || 'titik tujuan terpilih'));
                    lines.push('- Waktu layanan: hari ini pukul ' + input.waktu);
                    lines.push('- Total estimasi: Rp' + item.total.toLocaleString('id-ID'));
                    lines.push('Apakah menu tersedia dan biaya ini benar? Terima kasih!');

                    window.open('https://wa.me/' + item.warung.whatsapp + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');

                    fetch(@json(route('analitik.whatsapp')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ warung: item.warung.id, area: areaId }),
                    }).catch(function () {});
                });
            });
        })();
    </script>
</x-public-layout>
