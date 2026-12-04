<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\CheckTicketRequest;
use App\Models\ParkingArea;
use App\Models\ParkingTicket;
use App\Models\VehicleType;
use App\Services\FareCalculator;
use App\Support\Plate;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __construct(private FareCalculator $fares)
    {
    }

    /** Halaman publik: hero, tarif, widget slot, form cek tiket, kontak & peta. */
    public function index(): View
    {
        return view('landing.index', [
            'vehicleTypes' => VehicleType::active()->orderBy('id')->get(),
            'slots'        => $this->slotSummary(),
        ]);
    }

    /** Endpoint polling widget slot (JSON). Dipanggil JS tiap 10-15 detik. */
    public function slots(): JsonResponse
    {
        return response()->json($this->slotSummary());
    }

    /**
     * Cek tiket publik (AJAX). Input: nomor tiket ATAU plat nomor.
     * Plat selalu disamarkan; endpoint ini dibatasi rate limit 'ticket-check'.
     * Klien wajib mengirim header Accept: application/json agar error validasi berupa JSON.
     */
    public function checkTicket(CheckTicketRequest $request): JsonResponse
    {
        $term  = trim($request->validated('query'));
        $plate = Plate::normalize($term);

        // 1) cocokkan nomor tiket
        $ticket = ParkingTicket::with('vehicleType')
            ->where('ticket_number', strtoupper($term))
            ->first();

        // 2) jika tidak ada, cocokkan plat (utamakan tiket yang masih aktif, lalu yang terbaru)
        if (! $ticket && $plate !== '') {
            $ticket = ParkingTicket::with('vehicleType')
                ->where('license_plate', $plate)
                ->where('status', '!=', TicketStatus::Cancelled->value)
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->latest('entry_time')
                ->first();
        }

        if (! $ticket || $ticket->status === TicketStatus::Cancelled) {
            return response()->json(['message' => 'Data parkir tidak ditemukan. Periksa kembali nomor tiket / plat nomor.'], 404);
        }

        $isActive = $ticket->isActive();

        if ($isActive) {
            $calc     = $this->fares->calculate($ticket->vehicleType, $ticket->entry_time);
            $minutes  = $calc['minutes'];
            $amount   = $calc['total'];
        } else {
            $minutes  = (int) $ticket->duration_minutes;
            $amount   = (int) $ticket->total_amount;
        }

        return response()->json([
            'ticket_number' => $ticket->ticket_number,
            'plate'         => $ticket->masked_plate,
            'vehicle_type'  => $ticket->vehicleType->name,
            'status'        => $ticket->status->value,
            'status_label'  => $ticket->status->label(),
            'entry_time'    => $ticket->entry_time->translatedFormat('d M Y H:i'),
            'exit_time'     => $ticket->exit_time?->translatedFormat('d M Y H:i'),
            'duration'      => FareCalculator::formatDuration($minutes),
            'amount'        => $amount,
            'amount_label'  => 'Rp ' . number_format($amount, 0, ',', '.'),
            'is_estimate'   => $isActive,
            'note'          => $isActive
                ? 'Biaya di atas hanya perkiraan sementara. Total final dihitung saat kendaraan keluar.'
                : null,
        ]);
    }

    /** Ringkasan kapasitas; di-cache 5 detik agar ribuan pengunjung tidak membebani DB. */
    private function slotSummary(): array
    {
        return Cache::remember('landing.slots', 5, function () {
            $areas    = ParkingArea::active()->orderBy('area_name')->get();
            $capacity = (int) $areas->sum('max_capacity');
            $occupied = (int) $areas->sum('occupied_spots');

            return [
                'updated_at'      => now()->format('H:i:s'),
                'total_capacity'  => $capacity,
                'total_occupied'  => $occupied,
                'total_available' => max(0, $capacity - $occupied),
                'is_full'         => $capacity > 0 && $occupied >= $capacity,
                'areas'           => $areas->map(fn (ParkingArea $a) => [
                    'name'      => $a->area_name,
                    'capacity'  => $a->max_capacity,
                    'occupied'  => $a->occupied_spots,
                    'available' => $a->available_spots,
                    'percent'   => $a->occupancy_percent,
                    'is_full'   => $a->isFull(),
                ])->all(),
            ];
        });
    }
}
