<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_active', 'is_protected',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => Role::class,
            'is_active'         => 'boolean',
            'is_protected'      => 'boolean',
        ];
    }

    /* ---------------- Role helpers ---------------- */

    /** Cek apakah user memiliki salah satu role. Menerima Role enum atau string. */
    public function hasRole(Role|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $role = $role instanceof Role ? $role : Role::tryFrom($role);
            if ($role && $this->role === $role) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool { return $this->role === Role::SuperAdmin; }
    public function isAdmin(): bool      { return $this->role === Role::Admin; }
    public function isPetugas(): bool    { return $this->role === Role::Petugas; }

    /**
     * Apakah $this boleh mengelola (edit/hapus/nonaktifkan) $target?
     * - Tidak boleh mengelola diri sendiri lewat CRUD user.
     * - Akun protected (dari seeder) tidak bisa dikelola siapa pun.
     * - Admin hanya boleh mengelola Petugas.
     */
    public function canManage(self $target): bool
    {
        if ($this->is($target) || $target->is_protected) {
            return false;
        }

        return in_array($target->role, Role::manageableBy($this->role), true);
    }

    /* ---------------- Scopes ---------------- */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /* ---------------- Relasi ---------------- */

    public function entryTickets(): HasMany
    {
        return $this->hasMany(ParkingTicket::class, 'user_id_entry');
    }

    public function exitTickets(): HasMany
    {
        return $this->hasMany(ParkingTicket::class, 'user_id_exit');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
