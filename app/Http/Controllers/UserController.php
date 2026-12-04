<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Controllers\Concerns\LogsChanges;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    use LogsChanges;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $term = trim((string) $request->query('q'));
        $role = Role::tryFrom((string) $request->query('role'));

        $users = User::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")))
            ->when($role, fn ($q) => $q->where('role', $role->value))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', ['users' => $users, 'term' => $term, 'roleFilter' => $role?->value]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.form', [
            'user'  => new User(['is_active' => true, 'role' => Role::Petugas]),
            'roles' => $this->roleOptions(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated() + ['is_protected' => false]);
        $this->logCreated($user, "pengguna {$user->name} ({$user->role->label()})");

        return redirect()->route('users.index')->with('success', "Pengguna {$user->name} ditambahkan.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.form', ['user' => $user, 'roles' => $this->roleOptions()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']); // kosong = password tidak diubah
        }

        $user->update($data);
        $this->logUpdated($user, "pengguna {$user->name}");

        return redirect()->route('users.index')->with('success', "Pengguna {$user->name} diperbarui.");
    }

    /** Aktifkan / nonaktifkan akun tanpa menghapus. */
    public function toggle(User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $user->update(['is_active' => ! $user->is_active]);
        $this->logUpdated($user, "status pengguna {$user->name}");

        return back()->with('success', $user->is_active
            ? "Akun {$user->name} diaktifkan."
            : "Akun {$user->name} dinonaktifkan.");
    }

    /** Soft delete: riwayat transaksi yang dicatat pengguna ini tetap tampil. */
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $this->logDeleted($user, "pengguna {$user->name}");
        $user->delete();

        return redirect()->route('users.index')->with('success', "Pengguna {$user->name} dihapus.");
    }

    /** @return Role[] */
    private function roleOptions(): array
    {
        return Role::manageableBy(auth()->user()->role);
    }
}
