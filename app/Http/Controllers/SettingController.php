<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage-settings');

        return view('settings.edit', ['settings' => Setting::pluck('value', 'key')]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $before = Setting::pluck('value', 'key')->all();
        $diff   = ['before' => [], 'after' => []];

        // Teks biasa
        $text = $request->safe()->except(['logo', 'favicon', 'remove_logo', 'remove_favicon', 'logo_show_name']);
        foreach ($text as $key => $value) {
            $this->change($key, $value === null ? null : (string) $value, $before, $diff);
        }

        // Tampilkan nama di samping logo
        $this->change('logo_show_name', $request->boolean('logo_show_name') ? '1' : '0', $before, $diff);

        // Logo dan favicon
        $this->handleImage($request, 'logo', 'app_logo', 'remove_logo', $before, $diff);
        $this->handleImage($request, 'favicon', 'app_favicon', 'remove_favicon', $before, $diff);

        if ($diff['after'] !== []) {
            ActivityLog::record('update', 'Mengubah pengaturan sistem', null, $diff);
        }

        return back()->with('success', $diff['after'] === [] ? 'Tidak ada perubahan.' : 'Pengaturan disimpan.');
    }

    private function change(string $key, ?string $value, array $before, array &$diff): void
    {
        if (($before[$key] ?? null) === $value) {
            return;
        }

        $diff['before'][$key] = $before[$key] ?? null;
        $diff['after'][$key]  = $value;
        Setting::set($key, $value);
    }

    /** Simpan unggahan baru (file lama dihapus) atau hapus gambar bila diminta. */
    private function handleImage(Request $request, string $field, string $key, string $removeField, array $before, array &$diff): void
    {
        $old = $before[$key] ?? null;

        if ($request->hasFile($field)) {
            $file = $request->file($field);
            // Nama acak: mencegah tabrakan dan otomatis memperbarui cache browser
            $path = $file->storeAs('branding', $field . '-' . Str::random(10) . '.' . ($file->extension() ?: strtolower($file->getClientOriginalExtension())), 'public');

            $this->change($key, $path, $before, $diff);
            $this->deleteOld($old);

            return;
        }

        if ($request->boolean($removeField) && $old) {
            $this->change($key, null, $before, $diff);
            $this->deleteOld($old);
        }
    }

    private function deleteOld(?string $path): void
    {
        if ($path && Str::startsWith($path, 'branding/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
