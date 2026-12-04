<?php

namespace App\Models;

use App\Enums\FareType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'code', 'fare_type', 'base_fare', 'hourly_fare',
        'max_daily_fare', 'grace_period_minutes', 'lost_ticket_penalty', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fare_type'            => FareType::class,
            'base_fare'            => 'integer',
            'hourly_fare'          => 'integer',
            'max_daily_fare'       => 'integer',
            'grace_period_minutes' => 'integer',
            'lost_ticket_penalty'  => 'integer',
            'is_active'            => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(ParkingTicket::class);
    }
}
