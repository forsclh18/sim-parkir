<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\ParkingArea;
use App\Models\ParkingTicket;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $areas    = ParkingArea::active()->orderBy('area_name')->get();
        $capacity = (int) $areas->sum('max_capacity');
        $occupied = (int) $areas->sum('occupied_spots');
        $cancelled = TicketStatus::Cancelled->value;

        $enteredToday     = ParkingTicket::whereDate('entry_time', today())->where('status', '!=', $cancelled)->count();
        $enteredYesterday = ParkingTicket::whereDate('entry_time', today()->subDay())->where('status', '!=', $cancelled)->count();
        $exitedToday      = ParkingTicket::finished()->whereDate('exit_time', today())->count();

        $stats = [
            'entered_today' => $enteredToday,
            'entered_delta' => $enteredYesterday > 0 ? (int) round(($enteredToday - $enteredYesterday) / $enteredYesterday * 100) : null,
            'exited_today'  => $exitedToday,
            'revenue_today' => (int) ParkingTicket::finished()->whereDate('exit_time', today())->sum('total_amount'),
            'parked_now'    => ParkingTicket::active()->count(),
            'capacity'      => $capacity,
            'occupied'      => $occupied,
            'occupancy'     => $capacity > 0 ? min(100, (int) round($occupied / $capacity * 100)) : 0,
            'lost_today'    => ParkingTicket::where('status', TicketStatus::Lost->value)->whereDate('exit_time', today())->count(),
        ];

        // Kendaraan yang parkir lebih dari 12 jam
        $longParkedQuery = ParkingTicket::active()->where('entry_time', '<=', now()->subHours(12));
        $stats['long_parked'] = (clone $longParkedQuery)->count();
        $longParked = $longParkedQuery->with('vehicleType')->orderBy('entry_time')->limit(5)->get();

        $chart = null;
        if (auth()->user()->can('view-reports')) {
            $from = today()->subDays(6);
            $raw  = ParkingTicket::finished()
                ->where('exit_time', '>=', $from)
                ->selectRaw('DATE(exit_time) AS day, SUM(total_amount) AS total')
                ->groupBy('day')
                ->pluck('total', 'day');

            $labels = [];
            $values = [];
            for ($i = 0; $i < 7; $i++) {
                $d        = $from->copy()->addDays($i);
                $labels[] = $i === 6 ? 'Hari ini' : $d->translatedFormat('D');
                $values[] = (int) ($raw[$d->toDateString()] ?? 0);
            }
            $chart = ['labels' => $labels, 'values' => $values, 'total' => array_sum($values)];
        }

        $hour     = (int) now()->format('G');
        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 19 => 'Selamat sore',
            default    => 'Selamat malam',
        };

        $recent = ParkingTicket::with(['vehicleType', 'parkingArea'])->latest('id')->limit(8)->get();

        return view('dashboard.index', compact('stats', 'areas', 'chart', 'recent', 'longParked', 'greeting'));
    }
}
