@extends('layouts.app')

@section('title', 'Kendaraan masuk')
@section('page-title', 'Kendaraan masuk')

@section('content')
<div class="row g-4">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('transactions.entry.store') }}" id="entryForm" novalidate>
                    @csrf

                    <div class="mb-4">
                        <label for="license_plate" class="form-label fw-semibold">Plat nomor</label>
                        <input type="text" name="license_plate" id="license_plate" value="{{ old('license_plate') }}"
                               class="form-control form-control-lg pk-plate @error('license_plate') is-invalid @enderror"
                               placeholder="B 1234 XYZ" maxlength="15" autocomplete="off" autofocus required>
                        @error('license_plate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <span class="form-label fw-semibold d-block">Jenis kendaraan</span>
                        <div class="row g-2">
                            @foreach ($vehicleTypes as $type)
                                <div class="col-sm-4">
                                    <input type="radio" class="btn-check" name="vehicle_type_id" id="vt{{ $type->id }}"
                                           value="{{ $type->id }}" @checked(old('vehicle_type_id') == $type->id) required>
                                    <label class="btn btn-outline-primary w-100 text-start py-3" for="vt{{ $type->id }}">
                                        <span class="d-block fw-bold fs-5 pk-display">{{ $type->name }}</span>
                                        <span class="small">mulai <x-rupiah :value="$type->base_fare" /></span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('vehicle_type_id')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="parking_area_id" class="form-label fw-semibold">Area parkir</label>
                        <select name="parking_area_id" id="parking_area_id" class="form-select @error('parking_area_id') is-invalid @enderror">
                            <option value="">Otomatis (area dengan slot kosong terbanyak)</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" @selected(old('parking_area_id') == $area->id) @disabled($area->isFull())>
                                    {{ $area->area_name }} - {{ $area->isFull() ? 'penuh' : 'sisa ' . $area->available_spots . ' slot' }}
                                </option>
                            @endforeach
                        </select>
                        @error('parking_area_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-printer"></i> Buat tiket dan cetak struk
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card">
            <div class="card-header fw-semibold">Slot saat ini</div>
            <div class="card-body">
                @forelse ($areas as $area)
                    @php $tone = $area->isFull() ? 'danger' : ($area->occupancy_percent >= 80 ? 'warning' : 'success'); @endphp
                    <div class="{{ $loop->last ? '' : 'mb-3' }}">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold">{{ $area->area_name }}</span>
                            <span class="small text-muted">{{ $area->occupied_spots }} / {{ $area->max_capacity }}</span>
                        </div>
                        <div class="progress mt-1" role="progressbar" aria-valuenow="{{ $area->occupancy_percent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-{{ $tone }}" style="width: {{ $area->occupancy_percent }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Belum ada area parkir aktif. Minta admin menambahkannya di Master data.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Plat selalu huruf besar saat diketik
    const plate = document.getElementById('license_plate');
    plate.addEventListener('input', () => {
        const pos = plate.selectionStart;
        plate.value = plate.value.toUpperCase();
        plate.setSelectionRange(pos, pos);
    });
</script>
@endpush
