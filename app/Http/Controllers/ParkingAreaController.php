<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsChanges;
use App\Http\Requests\ParkingAreaRequest;
use App\Models\ActivityLog;
use App\Models\ParkingArea;
use App\Models\ParkingTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ParkingAreaController extends Controller
{
    use LogsChanges;

    public function index(): View
    {
        return view('parking-areas.index', ['areas' => ParkingArea::orderBy('area_name')->get()]);
    }

    public function create(): View
    {
        return view('parking-areas.form', ['parkingArea' => new ParkingArea(['is_active' => true])]);
    }

    public function store(ParkingAreaRequest $request): RedirectResponse
    {
        $area = ParkingArea::create($request->validated() + ['occupied_spots' => 0]);
        $this->logCreated($area, "area parkir {$area->area_name}");

        return redirect()->route('parking-areas.index')->with('success', "Area {$area->area_name} ditambahkan.");
    }

    public function edit(ParkingArea $parkingArea): View
    {
        return view('parking-areas.form', compact('parkingArea'));
    }

    public function update(ParkingAreaRequest $request, ParkingArea $parkingArea): RedirectResponse
    {
        $parkingArea->update($request->validated());
        $this->logUpdated($parkingArea, "area parkir {$parkingArea->area_name}");

        return redirect()->route('parking-areas.index')->with('success', "Area {$parkingArea->area_name} diperbarui.");
    }

    public function destroy(ParkingArea $parkingArea): RedirectResponse
    {
        $hasActive = ParkingTicket::active()->where('parking_area_id', $parkingArea->id)->exists();

        if ($parkingArea->occupied_spots > 0 || $hasActive) {
            return back()->with('error', "Area {$parkingArea->area_name} masih terisi kendaraan. Nonaktifkan saja bila tidak dipakai lagi.");
        }

        $this->logDeleted($parkingArea, "area parkir {$parkingArea->area_name}");
        $parkingArea->delete();

        return redirect()->route('parking-areas.index')->with('success', "Area {$parkingArea->area_name} dihapus.");
    }

    /** Samakan occupied_spots dengan jumlah tiket aktif (perbaikan jika angka slot menyimpang). */
    public function recalculate(ParkingArea $parkingArea): RedirectResponse
    {
        $actual = ParkingTicket::active()->where('parking_area_id', $parkingArea->id)->count();
        $before = $parkingArea->occupied_spots;

        $parkingArea->update(['occupied_spots' => $actual]);

        ActivityLog::record('update', "Menyinkronkan slot terisi area {$parkingArea->area_name}", $parkingArea, [
            'before' => ['occupied_spots' => $before],
            'after'  => ['occupied_spots' => $actual],
        ]);

        return back()->with('success', "Slot terisi {$parkingArea->area_name} disinkronkan: {$before} menjadi {$actual}.");
    }
}
