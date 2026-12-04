@extends('layouts.receipt')

@section('title', 'Struk masuk ' . $ticket->ticket_number)

@section('content')
@php use App\Models\Setting; @endphp
<div class="receipt">
    <div class="c">
        <div class="b">{{ Setting::get('app_name', config('app.name')) }}</div>
        <div>{{ Setting::get('address') }}</div>
        @if (Setting::get('phone'))<div>Telp. {{ Setting::get('phone') }}</div>@endif
    </div>
    <hr>
    <div class="c b">KARCIS MASUK</div>

    <div class="c qr my-1">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(110)->margin(0)->generate($ticket->ticket_number) !!}</div>
    <div class="c big">{{ $ticket->ticket_number }}</div>
    <hr>

    <table>
        <tr><td>Plat</td><td class="b">{{ $ticket->license_plate }}</td></tr>
        <tr><td>Jenis</td><td>{{ $ticket->vehicleType->name }}</td></tr>
        <tr><td>Area</td><td>{{ $ticket->parkingArea->area_name }}</td></tr>
        <tr><td>Masuk</td><td>{{ $ticket->entry_time->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Petugas</td><td>{{ $ticket->entryOfficer->name }}</td></tr>
    </table>
    <hr>
    <div class="c">{{ Setting::get('receipt_footer') }}</div>
</div>
@endsection
