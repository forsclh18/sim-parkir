@extends('layouts.receipt')

@section('title', 'Struk keluar ' . $ticket->ticket_number)

@section('content')
@php
    use App\Enums\TicketStatus;
    use App\Models\Setting;
    use App\Services\FareCalculator;
@endphp
<div class="receipt">
    <div class="c">
        <div class="b">{{ Setting::get('app_name', config('app.name')) }}</div>
        <div>{{ Setting::get('address') }}</div>
        @if (Setting::get('phone'))<div>Telp. {{ Setting::get('phone') }}</div>@endif
    </div>
    <hr>
    <div class="c b">STRUK PEMBAYARAN</div>
    @if ($ticket->status === TicketStatus::Lost)
        <div class="c b">** TIKET HILANG **</div>
    @endif
    <div class="c big">{{ $ticket->ticket_number }}</div>
    <hr>

    <table>
        <tr><td>Plat</td><td class="b">{{ $ticket->license_plate }}</td></tr>
        <tr><td>Jenis</td><td>{{ $ticket->vehicleType->name }}</td></tr>
        <tr><td>Masuk</td><td>{{ $ticket->entry_time->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Keluar</td><td>{{ $ticket->exit_time->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Durasi</td><td>{{ FareCalculator::formatDuration((int) $ticket->duration_minutes) }}</td></tr>
    </table>
    <hr>

    <table>
        <tr><td>Biaya parkir</td><td><x-rupiah :value="$ticket->total_amount - $ticket->penalty_amount" /></td></tr>
        @if ($ticket->penalty_amount > 0)
            <tr><td>Denda tiket hilang</td><td><x-rupiah :value="$ticket->penalty_amount" /></td></tr>
        @endif
        <tr class="b"><td>TOTAL</td><td><x-rupiah :value="$ticket->total_amount" /></td></tr>
        <tr><td>Bayar</td><td><x-rupiah :value="$ticket->amount_paid" /></td></tr>
        <tr><td>Kembali</td><td><x-rupiah :value="$ticket->change_amount" /></td></tr>
    </table>
    <hr>

    <table>
        <tr><td>Kasir</td><td>{{ $ticket->exitOfficer?->name ?? '-' }}</td></tr>
    </table>
    <hr>
    <div class="c">Terima kasih. Hati-hati di jalan.</div>
</div>
@endsection
