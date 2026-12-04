<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\CancelTicketRequest;
use App\Http\Requests\StoreEntryRequest;
use App\Http\Requests\StoreExitRequest;
use App\Models\ActivityLog;
use App\Models\ParkingArea;
use App\Models\ParkingTicket;
use App\Models\VehicleType;
use App\Services\FareCalculator;
use App\Support\Plate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Transaksi parkir: masuk, keluar (hitung biaya + bayar), tiket hilang, struk, pembatalan.
 *
 * Konkurensi: semua perubahan slot terjadi di DB::transaction + lockForUpdate(), sehingga dua
 * petugas yang input bersamaan tidak bisa melampaui kapasitas atau memproses tiket yang sama dua kali.
 */
class ParkingTransactionController extends Controller
{
    public function __construct(private FareCalculator $fares)
    {
    }

    /* =====================================================================
     |  DAFTAR
     * ===================================================================*/

    public function index(Request $request): View
    {
        $status = $request->query('status', 'active'); // active|completed|lost|cancelled|all
        $term   = trim((string) $request->query('q'));

        $tickets = ParkingTicket::with(['vehicleType', 'parkingArea', 'entryOfficer'])
            ->when($status !== 'all' && TicketStatus::tryFrom($status), fn ($q) => $q->where('status', $status))
            ->when($term !== '', function ($q) use ($term) {
                $plate = Plate::normalize($term);
                $q->where(function ($w) use ($term, $plate) {
                    $w->where('ticket_number', 'like', "%{$term}%");
                    if ($plate !== '') {
                        $w->orWhere('license_plate', 'like', "%{$plate}%");
                    }
                });
            })
            ->latest('entry_time')
            ->paginate(20)
            ->withQueryString();

        return view('transactions.index', compact('tickets', 'status', 'term'));
    }

    /* =====================================================================
     |  KENDARAAN MASUK
     * ===================================================================*/

    public function createEntry(): View
    {
        return view('transactions.entry', [
            'vehicleTypes' => VehicleType::active()->orderBy('id')->get(),
            'areas'        => ParkingArea::active()->orderBy('area_name')->get(),
        ]);
    }

    public function storeEntry(StoreEntryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $ticket = DB::transaction(function () use ($data) {
            // Kunci baris jenis kendaraan: menserialkan pembuatan nomor tiket per jenis.
            $type = VehicleType::active()->lockForUpdate()->findOrFail($data['vehicle_type_id']);

            // Satu plat hanya boleh punya satu tiket aktif.
            if (ParkingTicket::active()->where('license_plate', $data['license_plate'])->exists()) {
                throw ValidationException::withMessages([
                    'license_plate' => 'Kendaraan dengan plat ini masih tercatat parkir (tiket aktif).',
                ]);
            }

            $area = $this->pickArea($data['parking_area_id'] ?? null);
            $area->increment('occupied_spots'); // UPDATE atomik; baris area sudah terkunci

            $ticket = ParkingTicket::create([
                'ticket_number'   => $this->generateTicketNumber($type),
                'vehicle_type_id' => $type->id,
                'parking_area_id' => $area->id,
                'license_plate'   => $data['license_plate'],
                'entry_time'      => now(),
                'status'          => TicketStatus::Active,
                'user_id_entry'   => auth()->id(),
            ]);

            ActivityLog::record(
                'entry',
                "Kendaraan masuk {$ticket->license_plate} ({$type->name}) - tiket {$ticket->ticket_number}",
                $ticket,
                ['area' => $area->area_name],
            );

            return $ticket;
        });

        return redirect()
            ->route('transactions.receipt.entry', $ticket)
            ->with('success', "Tiket {$ticket->ticket_number} berhasil dibuat.");
    }

    /** Pilih area (terkunci). Jika tidak ditentukan: area aktif dengan slot kosong terbanyak. */
    private function pickArea(?int $areaId): ParkingArea
    {
        $query = ParkingArea::available()->lockForUpdate();

        $area = $areaId
            ? $query->whereKey($areaId)->first()
            : $query->orderByRaw('(max_capacity - occupied_spots) DESC')->first();

        if (! $area) {
            throw ValidationException::withMessages([
                'parking_area_id' => $areaId
                    ? 'Area yang dipilih penuh atau tidak aktif.'
                    : 'Semua area parkir penuh.',
            ]);
        }

        return $area;
    }

    /**
     * Format: {KODE}-{YYYYMMDD}-{URUT 4 digit}, mis. M-20261012-0001.
     * Aman dari duplikat karena dipanggil saat baris vehicle_types terkunci; kolom ticket_number
     * juga UNIQUE sebagai pengaman terakhir. Tiket tidak pernah dihapus (hanya dibatalkan),
     * sehingga count() konsisten.
     */
    private function generateTicketNumber(VehicleType $type): string
    {
        $prefix = sprintf('%s-%s-', $type->code, now()->format('Ymd'));
        $next   = ParkingTicket::where('ticket_number', 'like', $prefix . '%')->count() + 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function entryReceipt(ParkingTicket $ticket): View
    {
        $ticket->load(['vehicleType', 'parkingArea', 'entryOfficer']);

        return view('receipts.entry', compact('ticket'));
    }

    /* =====================================================================
     |  KENDARAAN KELUAR
     * ===================================================================*/

    /**
     * Halaman keluar. Tanpa ?q= : form scan/input nomor tiket (atau plat untuk tiket hilang).
     * Dengan ?q=  : tampilkan detail tiket aktif + rincian biaya + form pembayaran.
     */
    public function createExit(Request $request): View
    {
        $term   = trim((string) $request->query('q'));
        $isLost = $request->boolean('lost');
        $ticket = null;
        $calc   = null;

        if ($term !== '') {
            $ticket = $this->findActiveTicket($term);

            if ($ticket) {
                $calc = $this->fares->calculate($ticket->vehicleType, $ticket->entry_time, null, $isLost);
            }
        }

        return view('transactions.exit', [
            'term'     => $term,
            'ticket'   => $ticket,
            'calc'     => $calc,
            'isLost'   => $isLost,
            'notFound' => $term !== '' && ! $ticket,
        ]);
    }

    /** JSON kalkulasi biaya (untuk update live saat petugas mencentang "tiket hilang"). */
    public function calculate(Request $request, ParkingTicket $ticket): JsonResponse
    {
        abort_unless($ticket->isActive(), 422, 'Tiket sudah tidak aktif.');

        $calc = $this->fares->calculate($ticket->vehicleType, $ticket->entry_time, null, $request->boolean('lost'));

        return response()->json($calc + ['total_label' => 'Rp ' . number_format($calc['total'], 0, ',', '.')]);
    }

    public function storeExit(StoreExitRequest $request, ParkingTicket $ticket): RedirectResponse
    {
        $paid   = (int) $request->validated('amount_paid');
        $isLost = $request->boolean('is_lost');

        $ticket = DB::transaction(function () use ($ticket, $paid, $isLost) {
            // Kunci tiket: mencegah dua petugas memproses tiket yang sama bersamaan.
            $locked = ParkingTicket::with('vehicleType')->lockForUpdate()->findOrFail($ticket->getKey());

            if (! $locked->isActive()) {
                throw ValidationException::withMessages(['ticket' => 'Tiket ini sudah diproses sebelumnya.']);
            }

            $exitTime = now();
            $calc     = $this->fares->calculate($locked->vehicleType, $locked->entry_time, $exitTime, $isLost);

            if ($paid < $calc['total']) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'Nominal bayar kurang. Total tagihan saat ini: Rp '
                        . number_format($calc['total'], 0, ',', '.') . '.',
                ]);
            }

            $locked->update([
                'exit_time'        => $exitTime,
                'duration_minutes' => $calc['minutes'],
                'penalty_amount'   => $calc['penalty'],
                'total_amount'     => $calc['total'],
                'amount_paid'      => $paid,
                'change_amount'    => $paid - $calc['total'],
                'status'           => $isLost ? TicketStatus::Lost : TicketStatus::Completed,
                'user_id_exit'     => auth()->id(),
            ]);

            $this->releaseSlot($locked->parking_area_id);

            ActivityLog::record(
                'exit',
                "Kendaraan keluar {$locked->license_plate} - tiket {$locked->ticket_number}"
                    . ($isLost ? ' (TIKET HILANG)' : ''),
                $locked,
                ['total' => $calc['total'], 'penalty' => $calc['penalty'], 'paid' => $paid],
            );

            return $locked;
        });

        return redirect()
            ->route('transactions.receipt.exit', $ticket)
            ->with('success', 'Pembayaran berhasil. Kembalian: Rp ' . number_format($ticket->change_amount, 0, ',', '.'));
    }

    public function exitReceipt(ParkingTicket $ticket): View
    {
        abort_unless(in_array($ticket->status, [TicketStatus::Completed, TicketStatus::Lost], true), 404);

        $ticket->load(['vehicleType', 'parkingArea', 'entryOfficer', 'exitOfficer']);

        return view('receipts.exit', compact('ticket'));
    }

    /** Cari tiket AKTIF berdasarkan nomor tiket, atau plat nomor (alur tiket hilang). */
    private function findActiveTicket(string $term): ?ParkingTicket
    {
        $plate = Plate::normalize($term);

        return ParkingTicket::with(['vehicleType', 'parkingArea'])
            ->active()
            ->where(function ($q) use ($term, $plate) {
                $q->where('ticket_number', strtoupper($term));
                if ($plate !== '') {
                    $q->orWhere('license_plate', $plate);
                }
            })
            ->first();
    }

    /* =====================================================================
     |  PEMBATALAN / KOREKSI (khusus Super Admin)
     * ===================================================================*/

    public function cancel(CancelTicketRequest $request, ParkingTicket $ticket): RedirectResponse
    {
        Gate::authorize('cancel', $ticket);

        $reason = $request->validated('cancel_reason');

        DB::transaction(function () use ($ticket, $reason) {
            $locked = ParkingTicket::lockForUpdate()->findOrFail($ticket->getKey());

            if ($locked->status === TicketStatus::Cancelled) {
                throw ValidationException::withMessages(['cancel_reason' => 'Tiket ini sudah dibatalkan.']);
            }

            $previous = $locked->status;

            // Tiket yang masih aktif membatalkan -> slot dikembalikan.
            // Tiket selesai/hilang: kendaraan sudah keluar, slot sudah dikembalikan sebelumnya.
            if ($previous === TicketStatus::Active) {
                $this->releaseSlot($locked->parking_area_id);
            }

            $locked->update([
                'status'        => TicketStatus::Cancelled,
                'cancelled_at'  => now(),
                'cancelled_by'  => auth()->id(),
                'cancel_reason' => $reason,
            ]);

            ActivityLog::record(
                'cancel',
                "Membatalkan tiket {$locked->ticket_number} ({$locked->license_plate})",
                $locked,
                [
                    'previous_status' => $previous->value,
                    'total_amount'    => $locked->total_amount,
                    'reason'          => $reason,
                ],
            );
        });

        return back()->with('success', "Tiket {$ticket->ticket_number} berhasil dibatalkan.");
    }

    /** Kurangi occupied_spots secara atomik (tidak pernah di bawah 0). */
    private function releaseSlot(int $areaId): void
    {
        ParkingArea::withTrashed()
            ->whereKey($areaId)
            ->where('occupied_spots', '>', 0)
            ->decrement('occupied_spots');
    }
}
