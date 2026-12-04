@extends('layouts.landing')

@section('content')
@php
    use App\Enums\FareType;
    use App\Models\Setting;

    $appName   = Setting::get('app_name', config('app.name'));
    $lat       = (float) Setting::get('latitude', 0);
    $lng       = (float) Setting::get('longitude', 0);
    $minBase   = $vehicleTypes->min('base_fare');
    $calcTypes = $vehicleTypes->map(fn ($t) => [
        'id' => $t->id, 'name' => $t->name, 'fare' => $t->fare_type->value, 'base' => $t->base_fare,
        'hourly' => $t->hourly_fare, 'max' => $t->max_daily_fare, 'grace' => $t->grace_period_minutes,
    ])->values();
@endphp

{{-- ============ HERO + SLOT ============ --}}
<section class="pk-hero" id="slot">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="pk-tag"><i class="pk-dot"></i>{{ Setting::get('app_tagline', 'Informasi parkir langsung') }}</span>
                <h1 class="pk-h1">Cek slot dan biaya parkir sebelum berangkat.</h1>
                <p class="pk-lead">Lihat slot yang masih kosong, tarif tiap jenis kendaraan, dan perkiraan biaya parkir Anda tanpa perlu datang ke loket.</p>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="#slot-card" class="btn btn-primary btn-lg">Cek Ketersediaan Slot</a>
                    <a href="{{ route('login') }}" class="btn btn-outline-primary btn-lg">Login</a>
                </div>

                <div class="d-flex gap-3 flex-wrap">
                    <div class="pk-mini"><b id="miniAvail">{{ $slots['total_available'] }}</b><span>slot kosong</span></div>
                    <div class="pk-mini"><b>{{ $minBase ? 'Rp ' . number_format($minBase, 0, ',', '.') : '-' }}</b><span>tarif mulai</span></div>
                    <div class="pk-mini"><b>{{ Setting::get('operating_hours') ?: '24 jam' }}</b><span>jam buka</span></div>
                </div>
            </div>

            <div class="col-lg-6 d-flex justify-content-lg-end">
                <div class="pk-card pk-slotcard w-100" style="max-width:440px" id="slot-card">
                    <div id="heroSign" class="d-contents">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="pk-muted fw-medium">Slot tersedia</span>
                            <span class="pk-status" id="signStatus">-</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 my-2">
                            <span class="pk-bignum" id="signCount">0</span>
                            <span class="pk-muted" id="signSub"></span>
                        </div>
                    </div>
                    <div id="slotList" aria-live="polite"></div>
                    <div class="small pk-muted pk-live mt-3" id="slotLive">Diperbarui <span id="slotUpdated">-</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============ TARIF ============ --}}
<section class="pk-section" id="tarif">
    <div class="container">
        <div class="pk-eyebrow">Tarif</div>
        <h2 class="pk-h2">Tarif parkir</h2>
        <p class="pk-sub">Berlaku untuk semua area. Jam yang sudah dimulai dihitung penuh.</p>

        <div class="pk-card overflow-hidden" style="border-radius:18px">
            <div class="table-responsive">
                <table class="table pk-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Jenis kendaraan</th><th>Skema</th><th>Tarif awal</th><th>Jam berikutnya</th>
                            <th>Maks. per hari</th><th>Gratis</th><th>Denda tiket hilang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vehicleTypes as $t)
                            <tr>
                                <td class="fw-bold">{{ $t->name }}</td>
                                <td>{{ $t->fare_type->label() }}</td>
                                <td><x-rupiah :value="$t->base_fare" /></td>
                                <td>{!! $t->fare_type === FareType::Hourly ? e('Rp ' . number_format($t->hourly_fare, 0, ',', '.')) : '&ndash;' !!}</td>
                                <td>{!! $t->max_daily_fare ? e('Rp ' . number_format($t->max_daily_fare, 0, ',', '.')) : '&ndash;' !!}</td>
                                <td>{{ $t->grace_period_minutes > 0 ? $t->grace_period_minutes . ' menit' : '-' }}</td>
                                <td><x-rupiah :value="$t->lost_ticket_penalty" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center pk-muted py-4">Tarif belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($vehicleTypes->isNotEmpty())
        <div class="pk-panel">
            <div class="row align-items-center g-4">
                <div class="col-lg-4">
                    <h3 class="h4 mb-1">Hitung perkiraan biaya</h3>
                    <p class="pk-muted mb-0">Pilih jenis kendaraan dan durasi, hasilnya langsung terlihat.</p>
                </div>
                <div class="col-lg-5">
                    <div class="pk-seg mb-3" id="calcTypes" role="group" aria-label="Jenis kendaraan"></div>
                    <div class="d-flex justify-content-between small pk-muted"><span>Durasi parkir</span><b class="text-body" id="calcDur">3 jam</b></div>
                    <input type="range" id="calcRange" min="15" max="1440" step="15" value="180" aria-label="Durasi parkir">
                </div>
                <div class="col-lg-3 text-lg-end">
                    <div class="small pk-muted">Perkiraan biaya</div>
                    <div class="pk-total" id="calcOut">Rp 0</div>
                </div>
            </div>
        </div>
        @endif
    </div>
</section>

{{-- ============ CEK TIKET ============ --}}
<section class="pk-section" id="cek-tiket">
    <div class="container">
        <div class="pk-cta">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <h2 class="pk-h2 mb-2">Punya tiket parkir?</h2>
                    <p class="mb-0" style="color:#d6dbea;font-size:1.08rem">Masukkan nomor tiket atau plat nomor untuk melihat durasi dan perkiraan biaya sementara. Plat nomor ditampilkan sebagian demi privasi.</p>
                </div>
                <div class="col-lg-6">
                    <form id="checkForm" novalidate>
                        <label for="ticketQuery" class="visually-hidden">Nomor tiket atau plat nomor</label>
                        <div class="d-flex gap-2">
                            <input type="text" class="form-control form-control-lg" id="ticketQuery" name="query" maxlength="30"
                                   placeholder="M-20261014-0001 atau B 1234 XYZ" autocomplete="off" required>
                            <button class="btn btn-light btn-lg fw-semibold px-4 text-nowrap" type="submit" id="checkBtn">Cek tiket</button>
                        </div>
                        <div class="mt-3 d-none" id="checkError" role="alert">
                            <div class="alert alert-light border-0 mb-0 py-2" id="checkErrorText"></div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============ FAQ ============ --}}
@php
    $graces    = $vehicleTypes->pluck('grace_period_minutes')->unique()->values();
    $graceText = $graces->count() === 1
        ? ($graces[0] > 0 ? "Ya. {$graces[0]} menit pertama tidak dikenakan biaya." : 'Tidak ada masa gratis. Biaya dihitung sejak kendaraan masuk.')
        : 'Ada, dan lamanya berbeda untuk tiap jenis kendaraan. Lihat kolom Gratis pada tabel tarif di atas.';

    $faqs = [
        ['Bagaimana tarif parkir dihitung?', 'Tarif awal dikenakan untuk jam pertama, lalu tarif jam berikutnya untuk setiap jam yang dimulai. Tiap jenis kendaraan punya batas maksimal per hari. Rinciannya ada di tabel tarif di atas.'],
        ['Apakah ada masa gratis?', $graceText],
        ['Bagaimana jika tiket parkir saya hilang?', 'Sampaikan ke petugas di pintu keluar. Petugas akan mencari data parkir Anda lewat plat nomor. Anda dikenai biaya parkir sesuai durasi ditambah denda tiket hilang sesuai jenis kendaraan (lihat kolom Denda tiket hilang pada tabel tarif).'],
        ['Bagaimana cara melihat biaya parkir saya sebelum keluar?', 'Gunakan fitur Cek tiket di halaman ini: masukkan nomor tiket atau plat nomor. Biaya yang tampil hanya perkiraan sementara; total final dihitung saat kendaraan keluar.'],
        ['Mengapa plat nomor saya tampil sebagian?', 'Demi privasi, plat nomor pada hasil pengecekan disamarkan sehingga orang lain tidak bisa menelusuri kendaraan Anda.'],
        ['Seberapa baru data slot yang ditampilkan?', 'Data slot diperbarui otomatis setiap 10 detik. Pada jam sibuk, jumlah slot bisa berubah cepat, jadi anggap angkanya sebagai gambaran.'],
        ['Pembayaran apa yang diterima?', 'Saat ini pembayaran dilakukan tunai di pintu keluar. Petugas akan memberikan struk dan kembalian.'],
        ['Bagaimana jika semua area parkir penuh?', 'Area yang penuh ditandai Penuh pada widget slot. Selama semua area penuh, kendaraan baru belum dapat dicatat masuk sampai ada slot yang kosong.'],
    ];
@endphp
<section class="pk-section" id="faq">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <div class="pk-eyebrow">FAQ</div>
                <h2 class="pk-h2">Pertanyaan yang sering diajukan</h2>
                <p class="pk-sub">Belum menemukan jawabannya? Tanyakan ke petugas di lokasi atau hubungi kami lewat kontak di bawah.</p>
                <a href="#kontak" class="btn btn-outline-primary">Lihat kontak</a>
            </div>
            <div class="col-lg-8">
                <div class="accordion pk-faq" id="faqList">
                    @foreach ($faqs as $i => [$q, $a])
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#faq{{ $i }}" aria-expanded="{{ $i ? 'false' : 'true' }}" aria-controls="faq{{ $i }}">{{ $q }}</button>
                            </h3>
                            <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" data-bs-parent="#faqList">
                                <div class="accordion-body">{{ $a }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============ KONTAK ============ --}}
<section class="pk-section" id="kontak">
    <div class="container">
        <div class="pk-eyebrow">Kontak</div>
        <h2 class="pk-h2 mb-4">Lokasi dan bantuan</h2>
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="pk-card h-100 p-4">
                    <dl class="mb-0">
                        <dt>Alamat</dt><dd class="mb-3 pk-muted">{{ Setting::get('address', '-') }}</dd>
                        <dt>Telepon</dt>
                        <dd class="mb-3">@if ($phone = Setting::get('phone'))<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>@else - @endif</dd>
                        <dt>Email</dt>
                        <dd class="mb-3">@if ($email = Setting::get('email'))<a href="mailto:{{ $email }}">{{ $email }}</a>@else - @endif</dd>
                        <dt>Jam operasional</dt><dd class="mb-0 pk-muted">{{ Setting::get('operating_hours', '-') }}</dd>
                    </dl>
                    @if ($lat && $lng)
                        <a class="btn btn-outline-primary btn-sm mt-4" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $lat }},{{ $lng }}">
                            <i class="bi bi-geo-alt"></i> Buka di Google Maps
                        </a>
                    @endif
                </div>
            </div>
            <div class="col-lg-7">
                <div class="pk-card h-100 overflow-hidden">
                    @php
                        // Prioritas: kode sematan dari Pengaturan, lalu peta dari koordinat.
                        $mapSrc = Setting::get('map_embed')
                            ?: (($lat && $lng) ? 'https://www.google.com/maps?q=' . $lat . ',' . $lng . '&z=16&output=embed' : null);
                    @endphp
                    @if ($mapSrc)
                        <iframe src="{{ $mapSrc }}" title="Peta lokasi parkir" loading="lazy" allowfullscreen
                                referrerpolicy="no-referrer-when-downgrade"
                                style="border:0;display:block;width:100%;height:100%;min-height:340px"></iframe>
                    @else
                        <div class="d-flex h-100 align-items-center justify-content-center pk-muted text-center p-4" style="min-height:340px">
                            Peta belum diatur. Isi koordinat atau tautan peta di menu Pengaturan.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===================== MODAL HASIL CEK TIKET ===================== --}}
<div class="modal fade" id="ticketModal" tabindex="-1" aria-labelledby="ticketModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title h4" id="ticketModalLabel">Hasil pengecekan</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="ticketResult"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    /* ---------- Slot live ---------- */
    const slotUrl = @json(route('landing.slots'));

    const renderSlots = (d) => {
        const sign = document.getElementById('heroSign');
        sign.classList.toggle('is-full', d.is_full);
        document.getElementById('signStatus').textContent = d.is_full ? 'PENUH' : 'TERSEDIA';
        const mini = document.getElementById('miniAvail'); if (mini) mini.textContent = d.total_available;
        document.getElementById('signCount').textContent = d.total_available;
        document.getElementById('signSub').textContent = 'slot kosong dari ' + d.total_capacity;
        document.getElementById('slotUpdated').textContent = d.updated_at;

        document.getElementById('slotList').innerHTML = d.areas.length
            ? d.areas.map((a) => {
                const tone = a.is_full ? 'danger' : (a.percent >= 80 ? 'warning' : 'success');
                return `
                <div>
                  <div class="pk-slot-row">
                    <div class="d-flex justify-content-between align-items-baseline">
                      <span class="fw-semibold">${esc(a.name)}</span>
                      <span class="text-muted small">${a.occupied} terisi dari ${a.capacity}</span>
                    </div>
                    <div class="progress my-2" role="progressbar" aria-label="Keterisian ${esc(a.name)}"
                         aria-valuenow="${a.percent}" aria-valuemin="0" aria-valuemax="100">
                      <div class="progress-bar bg-${tone}" style="width:${a.percent}%"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="badge text-bg-${tone}">${a.is_full ? 'Penuh' : 'Tersedia'}</span>
                      <span class="small">${a.available} slot kosong</span>
                    </div>
                  </div>
                </div>`;
            }).join('')
            : '<div class="alert alert-light border mb-0">Belum ada area parkir yang aktif.</div>';
    };

    const refreshSlots = async () => {
        try {
            const res = await fetch(slotUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error();
            renderSlots(await res.json());
        } catch (e) {
            document.getElementById('slotUpdated').textContent = 'terputus, mencoba lagi...';
        }
    };

    renderSlots(@json($slots));
    setInterval(() => { if (!document.hidden) refreshSlots(); }, 10000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshSlots(); });

    /* ---------- Cek tiket ---------- */
    const form = document.getElementById('checkForm');
    const errBox = document.getElementById('checkError');
    const errText = document.getElementById('checkErrorText');
    const btn = document.getElementById('checkBtn');
    const statusTone = { active: 'warning text-dark', completed: 'success', lost: 'danger' };

    const showError = (msg) => { errText.textContent = msg; errBox.classList.remove('d-none'); };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errBox.classList.add('d-none');

        const query = document.getElementById('ticketQuery').value.trim();
        if (query.length < 3) { showError('Masukkan minimal 3 karakter.'); return; }

        btn.disabled = true; btn.textContent = 'Memeriksa...';
        try {
            const res = await fetch(@json(route('landing.check-ticket')), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ query }),
            });
            const data = await res.json().catch(() => ({}));

            if (res.status === 429) return showError('Terlalu banyak percobaan. Coba lagi dalam satu menit.');
            if (res.status === 422) return showError(data.errors?.query?.[0] ?? 'Input tidak valid.');
            if (!res.ok) return showError(data.message ?? 'Terjadi kesalahan. Coba lagi.');

            const rows = [
                ['Nomor tiket', `<strong>${esc(data.ticket_number)}</strong>`],
                ['Plat nomor', esc(data.plate)],
                ['Jenis kendaraan', esc(data.vehicle_type)],
                ['Status', `<span class="badge text-bg-${statusTone[data.status] ?? 'secondary'}">${esc(data.status_label)}</span>`],
                ['Masuk', esc(data.entry_time)],
                ...(data.exit_time ? [['Keluar', esc(data.exit_time)]] : []),
                ['Durasi', esc(data.duration)],
                [data.is_estimate ? 'Perkiraan biaya' : 'Total dibayar', `<span class="fs-4 fw-bold">${esc(data.amount_label)}</span>`],
            ];

            document.getElementById('ticketResult').innerHTML =
                `<dl class="row mb-0">${rows.map(([k, v]) => `<dt class="col-5 fw-normal text-muted">${k}</dt><dd class="col-7">${v}</dd>`).join('')}</dl>`
                + (data.note ? `<div class="alert alert-warning small mt-3 mb-0">${esc(data.note)}</div>` : '');

            bootstrap.Modal.getOrCreateInstance(document.getElementById('ticketModal')).show();
        } catch (err) {
            showError('Tidak dapat terhubung ke server. Periksa koneksi Anda.');
        } finally {
            btn.disabled = false; btn.textContent = 'Cek tiket';
        }
    });

})();
</script>

<script>
/* Kalkulator biaya: aturan yang sama dengan FareCalculator di server. */
(() => {
    const types = @json($calcTypes);
    const box = document.getElementById('calcTypes');
    if (!box || !types.length) return;

    const range = document.getElementById('calcRange');
    let sel = types[Math.min(1, types.length - 1)];

    const raw = (t, m) => m <= 0 ? 0 : t.base + Math.max(0, Math.ceil(m / 60) - 1) * t.hourly;
    const fee = (t, m) => {
        if (m <= t.grace) return 0;
        if (t.fare === 'flat') return t.base;
        const days = Math.floor(m / 1440), rest = m % 1440;
        let dayFee = raw(t, 1440), restFee = raw(t, rest);
        if (t.max !== null) { dayFee = Math.min(dayFee, t.max); restFee = Math.min(restFee, t.max); }
        return days * dayFee + restFee;
    };
    const label = (m) => { const h = Math.floor(m / 60), r = m % 60; return h && r ? h + ' jam ' + r + ' menit' : h ? h + ' jam' : r + ' menit'; };

    const draw = () => {
        const m = Number(range.value);
        document.getElementById('calcDur').textContent = label(m);
        document.getElementById('calcOut').textContent = 'Rp ' + fee(sel, m).toLocaleString('id-ID');
        box.querySelectorAll('button').forEach((b) => b.classList.toggle('on', Number(b.dataset.id) === sel.id));
    };

    types.forEach((t) => {
        const b = document.createElement('button');
        b.type = 'button'; b.dataset.id = t.id; b.textContent = t.name;
        b.addEventListener('click', () => { sel = t; draw(); });
        box.appendChild(b);
    });
    range.addEventListener('input', draw);
    draw();
})();
</script>
@endpush
