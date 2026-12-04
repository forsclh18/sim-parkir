<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParkingArea extends Model
{
    use SoftDeletes;

    protected $fillable = ['area_name', 'max_capacity', 'occupied_spots', 'is_active'];

    protected function casts(): array
    {
        return [
            'max_capacity'   => 'integer',
            'occupied_spots' => 'integer',
            'is_active'      => 'boolean',
        ];
    }

    /** Sisa slot kosong. */
    protected function availableSpots(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->max_capacity - $this->occupied_spots));
    }

    /** Persentase keterisian (0-100). */
    protected function occupancyPercent(): Attribute
    {
        return Attribute::get(fn () => $this->max_capacity > 0
            ? min(100, (int) round($this->occupied_spots / $this->max_capacity * 100))
            : 0);
    }

    public function isFull(): bool
    {
        return $this->occupied_spots >= $this->max_capacity;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Area yang masih punya slot kosong. */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->active()->whereColumn('occupied_spots', '<', 'max_capacity');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(ParkingTicket::class);
    }
}
