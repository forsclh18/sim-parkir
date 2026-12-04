<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Struk') | {{ \App\Models\Setting::get('app_name', config('app.name')) }}</title>
    @php
        $paper = (int) \App\Models\Setting::get('paper_width', 58);
        $paper = in_array($paper, [58, 80], true) ? $paper : 58;
    @endphp
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #e9e8e3; }
        .receipt {
            width: {{ $paper }}mm; margin: 1.5rem auto; padding: 4mm 3mm; background: #fff;
            font: 12px/1.35 'Courier New', Courier, monospace; color: #000;
            box-shadow: 0 1px 6px rgba(0,0,0,.2);
        }
        .receipt .c { text-align: center; }
        .receipt .b { font-weight: bold; }
        .receipt .big { font-size: 15px; font-weight: bold; letter-spacing: .5px; word-break: break-all; }
        .receipt hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; opacity: 1; }
        .receipt table { width: 100%; border-collapse: collapse; }
        .receipt td { padding: 1px 0; vertical-align: top; }
        .receipt td:last-child { text-align: right; padding-left: 6px; }
        .receipt .qr svg { width: 30mm; height: 30mm; }

        @page { size: {{ $paper }}mm auto; margin: 2mm; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .receipt { width: 100%; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="no-print container py-3" style="max-width: 520px">
        @include('partials.flash')
        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak ulang struk</button>
            <a href="{{ route('transactions.entry.create') }}" class="btn btn-outline-primary">Kendaraan masuk</a>
            <a href="{{ route('transactions.exit.create') }}" class="btn btn-outline-primary">Kendaraan keluar</a>
            <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Daftar tiket</a>
        </div>
    </div>

    @yield('content')

    {{-- Cetak otomatis hanya sesaat setelah transaksi dibuat (ada pesan sukses), bukan saat halaman dibuka ulang. --}}
    @if (session('success'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
