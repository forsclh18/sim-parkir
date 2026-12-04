<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsChanges;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Profil sendiri: semua role boleh mengubah nama dan mengganti password. */
class ProfileController extends Controller
{
    use LogsChanges;

    public function edit(): View
    {
        return view('profile.edit');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update($request->validated());
        $this->logUpdated($user, 'profil sendiri');

        return back()->with('success', 'Profil diperbarui.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);

        ActivityLog::record('password', 'Mengganti password sendiri', $user);

        return back()->with('success', 'Password berhasil diganti.');
    }
}
