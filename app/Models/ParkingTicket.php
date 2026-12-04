<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ParkingTicket extends Model
{
    protected $fillable = [
        'ticket_number', 'vehicle_type_id', 'parking_area_id', 'license_plate',
        'entry_time', 'exit_time', 'duration_minutes',
        'total_amount', 'penalty_amount', 'amount_paid', 'change_amount',
        'status', 'user_id_entry', 'user_id_exit',
        'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'entry_time'       => 'datetime',
            'exit_time'        => 'datetime',
            'cancelled_at'     => 'datetime',
            'status'           => TicketStatus::class,
            'duration_minutes' => 'integer',
            'total_amount'     => 'integer',
            'penalty_amount'   => 'integer',
            'amount_paid'      => 'integer',
            'change_amount'    => 'integer',
        ];
    }

    /* ---------------- Relasi ---------------- */
    // withTrashed(): riwayat tiket tetap utuh walau master data di-soft-delete.

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class)->withTrashed();
    }

    public function parkingArea(): BelongsTo
    {
        return $this->belongsTo(ParkingArea::class)->withTrashed();
    }

    public function entryOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id_entry')->withTrashed();
    }

    public function exitOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id_exit')->withTrashed();
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }

    /* ---------------- Scopes ---------------- */

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', TicketStatus::Active);
    }

    /** Tiket yang sudah dibayar/selesai (dipakai untuk pendapatan). */
    public function scopeFinished(Builder $q): Builder
    {
        return $q->whereIn('status', [TicketStatus::Completed, TicketStatus::Lost]);
    }

    public function scopeEnteredToday(Builder $q): Builder
    {
        return $q->whereDate('entry_time', today());
    }

    public function scopeExitedToday(Builder $q): Builder
    {
        return $q->whereDate('exit_time', today());
    }

    /* ---------------- Helpers ---------------- */

    public function isActive(): bool
    {
        return $this->status === TicketStatus::Active;
    }

    /** Durasi berjalan (menit, dibulatkan ke atas) sampai $until atau sekarang. */
    public function elapsedMinutes(?Carbon $until = null): int
    {
        $until ??= now();

        return (int) max(0, ceil($this->entry_time->diffInMinutes($until)));
    }

    /** Plat tersamarkan untuk tampilan publik, mis. B1***XYZ. */
    protected function maskedPlate(): Attribute
    {
        return Attribute::get(function () {
            $plate = strtoupper(preg_replace('/\s+/', '', $this->license_plate));

            return strlen($plate) <= 5 ? $plate : Str::mask($plate, '*', 2, -3);
        });
    }
}
