<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::SuperAdmin, Role::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::SuperAdmin, Role::Admin);
    }

    /**
     * Admin hanya boleh mengelola Petugas; Super Admin boleh semua kecuali diri sendiri
     * dan akun protected (lihat User::canManage()).
     * Catatan: role BARU yang diberikan saat create/update harus divalidasi di Form Request
     * dengan Role::manageableBy($user->role) (Bagian 4).
     */
    public function update(User $user, User $target): bool
    {
        return $user->canManage($target);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->canManage($target);
    }
}
