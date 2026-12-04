@extends('layouts.app')

@section('title', 'Kendaraan keluar')
@section('page-title', 'Kendaraan keluar')

@section('content')
<div class="row g-4">
    <div class="col-xl-5">
        <div class="card">
            <div class="card-body p-4">
                <form method="GET" action="{{ route('transactions.exit.create') }}" id="searchForm">
                    <label for="q" class="form-label fw-semibold">Nomor tiket</label>
                    <input type="text" name="q" id="q" value="{{ $term }}" class="form-control form-control-lg"
                           placeholder="Scan QR atau ketik nomor tiket" autocomplete="off" autofocus required>
                    <div class="form-text">Tiket hilang? Cari memakai plat nomor kendaraan, lalu centang &ldquo;Tiket hilang&rdquo; saat pembayaran.</div>

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i> Cari tiket</button>
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#scanModal">
                            <i class="bi bi-qr-code-scan"></i> Scan QR
                        </button>
                    </div>
                </form>

                @if ($notFound)
                    <div class="alert alert-warning mt-3 mb-0">
                        Tiket aktif untuk &ldquo;{{ $term }}&rdquo; tidak ditemukan. Periksa nomor tiketnya, atau cari dengan plat nomor.
                        Tiket yang sudah selesai atau dibatalkan tidak bisa diproses lagi.
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($ticket)
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">{{ $ticket->ticket_number }}</span>
                <x-status-badge :status="$ticket->status" />
            </div>
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <span class="pk-plate d-inline-block px-4 py-1">{{ $ticket->license_plate }}</span>
                </div>

                <dl class="row mb-4">
                    <dt class="col-sm-4 fw-normal text-muted">Jenis kendaraan</dt>
                    <dd class="col-sm-8">{{ $ticket->vehicleType->name }}</dd>
                    <dt class="col-sm-4 fw-normal text-muted">Area</dt>
                    <dd class="col-sm-8">{{ $ticket->parkingArea->area_name }}</dd>
                    <dt class="col-sm-4 fw-normal text-muted">Masuk</dt>
                    <dd class="col-sm-8 mb-0">{{ $ticket->entry_time->translatedFormat('d F Y, H:i') }}</dd>
                </dl>

                <form method="POST" action="{{ route('transactions.exit.store', $ticket) }}" id="payForm" novalidate>
                    @csrf

                    <table class="table mb-3">
                        <tbody>
                            <tr><td>Durasi</td><td class="text-end" id="calcDuration">{{ $calc['duration_label'] }}</td></tr>
                            <tr><td>Biaya parkir</td><td class="text-end" id="calcFee">Rp {{ number_format($calc['parking_fee'], 0, ',', '.') }}</td></tr>
                            <tr id="penaltyRow" class="{{ $calc['penalty'] > 0 ? '' : 'd-none' }}">
                                <td>Denda tiket hilang</td>
                                <td class="text-end text-danger" id="calcPenalty">Rp {{ number_format($calc['penalty'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <span class="fw-semibold">Total bayar</span>
                        <span class="pk-total" id="calcTotal">Rp {{ number_format($calc['total'], 0, ',', '.') }}</span>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_lost" id="is_lost" value="1"
                               @checked($isLost || old('is_lost'))>
                        <label class="form-check-label" for="is_lost">
                            Tiket hilang (denda <x-rupiah :value="$ticket->vehicleType->lost_ticket_penalty" />)
                        </label>
                    </div>

                    <label for="amount_paid" class="form-label fw-semibold">Nominal bayar</label>
                    <div class="input-group input-group-lg mb-2">
                        <span class="input-group-text">Rp</span>
                        <input type="text" inputmode="numeric" name="amount_paid" id="amount_paid" value="{{ old('amount_paid') }}"
                               class="form-control text-end @error('amount_paid') is-invalid @enderror" autocomplete="off" required>
                        @error('amount_paid')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-3" id="quickAmounts">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-exact="1">Uang pas</button>
                        @foreach ([5000, 10000, 20000, 50000, 100000] as $nominal)
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-amount="{{ $nominal }}">{{ number_format($nominal, 0, ',', '.') }}</button>
                        @endforeach
                    </div>

                    <div class="alert alert-secondary d-flex justify-content-between mb-4" id="changeBox">
                        <span id="changeLabel">Kembalian</span>
                        <strong id="changeValue">Rp 0</strong>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100" id="payBtn" disabled>
                        <i class="bi bi-printer"></i> Proses dan cetak struk keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>

{{-- Modal scan QR --}}
<div class="modal fade" id="scanModal" tabindex="-1" aria-labelledby="scanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title h4" id="scanModalLabel">Scan QR tiket</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div id="qrReader" style="width:100%"></div>
                <div class="text-danger small mt-2" id="scanError"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    /* ---------- Scan QR (kamera) ---------- */
    const scanEl = document.getElementById('scanModal');
    const searchForm = document.getElementById('searchForm');
    let scanner = null;

    scanEl.addEventListener('shown.bs.modal', async () => {
        const err = document.getElementById('scanError');
        err.textContent = '';
        if (!window.Html5Qrcode) { err.textContent = 'Pemindai gagal dimuat. Periksa koneksi internet.'; return; }

        scanner = new Html5Qrcode('qrReader');
        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                (text) => {
                    document.getElementById('q').value = text.trim();
                    bootstrap.Modal.getInstance(scanEl).hide();
                    searchForm.requestSubmit();
                },
            );
        } catch (e) {
            err.textContent = 'Kamera tidak bisa dibuka. Buka lewat HTTPS atau localhost, lalu izinkan akses kamera.';
        }
    });

    scanEl.addEventListener('hidden.bs.modal', async () => {
        if (scanner) {
            try { await scanner.stop(); scanner.clear(); } catch (e) {}
            scanner = null;
        }
    });

    @if ($ticket)
    /* ---------- Pembayaran ---------- */
    const calcUrl = @json(route('transactions.calculate', $ticket));
    const el = (id) => document.getElementById(id);
    const rp = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
    const digits = (s) => Number(String(s).replace(/\D/g, '')) || 0;

    let total = @json($calc['total']);
    const amount = el('amount_paid');

    const refreshChange = () => {
        const paid = digits(amount.value);
        const diff = paid - total;
        const ok = amount.value !== '' && diff >= 0;

        el('changeLabel').textContent = diff >= 0 || amount.value === '' ? 'Kembalian' : 'Kurang';
        el('changeValue').textContent = rp(amount.value === '' ? 0 : Math.abs(diff));
        el('changeBox').className = 'alert d-flex justify-content-between mb-4 ' + (amount.value === '' ? 'alert-secondary' : (ok ? 'alert-success' : 'alert-danger'));
        el('payBtn').disabled = !ok;
    };

    const setAmount = (n) => { amount.value = Number(n).toLocaleString('id-ID'); refreshChange(); };

    amount.addEventListener('input', () => {
        const d = digits(amount.value);
        amount.value = amount.value.replace(/\D/g, '') === '' ? '' : d.toLocaleString('id-ID');
        refreshChange();
    });

    el('quickAmounts').addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        setAmount(b.dataset.exact ? total : b.dataset.amount);
    });

    el('is_lost').addEventListener('change', async (e) => {
        try {
            const res = await fetch(calcUrl + '?lost=' + (e.target.checked ? 1 : 0), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error();
            const c = await res.json();
            total = c.total;
            el('calcDuration').textContent = c.duration_label;
            el('calcFee').textContent = rp(c.parking_fee);
            el('calcPenalty').textContent = rp(c.penalty);
            el('penaltyRow').classList.toggle('d-none', c.penalty <= 0);
            el('calcTotal').textContent = rp(c.total);
            refreshChange();
        } catch (err) {
            alert('Gagal menghitung ulang biaya. Muat ulang halaman lalu coba lagi.');
            e.target.checked = !e.target.checked;
        }
    });

    if (amount.value === '' && total === 0) amount.value = '0';
    refreshChange();
    amount.focus();

    // Setelah validasi gagal, centang "tiket hilang" dipulihkan dari old input: hitung ulang agar total sesuai.
    if (el('is_lost').checked && !@json((bool) $isLost)) {
        el('is_lost').dispatchEvent(new Event('change'));
    }
    @endif
})();
</script>
@endpush
