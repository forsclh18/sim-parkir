<?php

namespace App\Http\Controllers;

use App\Enums\FareType;
use App\Http\Controllers\Concerns\LogsChanges;
use App\Http\Requests\VehicleTypeRequest;
use App\Models\ParkingTicket;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VehicleTypeController extends Controller
{
    use LogsChanges;

    public function index(): View
    {
        return view('vehicle-types.index', ['types' => VehicleType::orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('vehicle-types.form', [
            'vehicleType' => new VehicleType([
                'fare_type' => FareType::Hourly, 'grace_period_minutes' => 0, 'is_active' => true,
            ]),
        ]);
    }

    public function store(VehicleTypeRequest $request): RedirectResponse
    {
        $type = VehicleType::create($request->validated());
        $this->logCreated($type, "jenis kendaraan {$type->name}");

        return redirect()->route('vehicle-types.index')->with('success', "Jenis kendaraan {$type->name} ditambahkan.");
    }

    public function edit(VehicleType $vehicleType): View
    {
        return view('vehicle-types.form', compact('vehicleType'));
    }

    public function update(VehicleTypeRequest $request, VehicleType $vehicleType): RedirectResponse
    {
        $vehicleType->update($request->validated());
        $this->logUpdated($vehicleType, "jenis kendaraan {$vehicleType->name}");

        return redirect()->route('vehicle-types.index')->with('success', "Jenis kendaraan {$vehicleType->name} diperbarui.");
    }

    /** Soft delete: riwayat tiket lama tetap utuh. Ditolak jika masih ada tiket aktif. */
    public function destroy(VehicleType $vehicleType): RedirectResponse
    {
        if (ParkingTicket::active()->where('vehicle_type_id', $vehicleType->id)->exists()) {
            return back()->with('error', "{$vehicleType->name} tidak bisa dihapus karena masih ada kendaraan yang parkir. Nonaktifkan saja bila perlu.");
        }

        $this->logDeleted($vehicleType, "jenis kendaraan {$vehicleType->name}");
        $vehicleType->delete();

        return redirect()->route('vehicle-types.index')->with('success', "Jenis kendaraan {$vehicleType->name} dihapus.");
    }
}
