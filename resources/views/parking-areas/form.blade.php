@extends('layouts.app')

@php $isEdit = $parkingArea->exists; @endphp
@section('title', $isEdit ? 'Ubah area parkir' : 'Tambah area parkir')
@section('page-title', $isEdit ? 'Ubah area parkir' : 'Tambah area parkir')

@section('content')
<div class="row"><div class="col-xl-6">
<div class="card"><div class="card-body p-4">
    <form method="POST" action="{{ $isEdit ? route('parking-areas.update', $parkingArea) : route('parking-areas.store') }}" novalidate>
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="mb-3">
            <label for="area_name" class="form-label">Nama area</label>
            <input type="text" id="area_name" name="area_name" value="{{ old('area_name', $parkingArea->area_name) }}" maxlength="100" required
                   class="form-control @error('area_name') is-invalid @enderror" placeholder="Contoh: Area Motor Lantai 1">
            @error('area_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="max_capacity" class="form-label">Kapasitas maksimal (slot)</label>
            <input type="number" min="1" id="max_capacity" name="max_capacity" value="{{ old('max_capacity', $parkingArea->max_capacity) }}" required
                   class="form-control @error('max_capacity') is-invalid @enderror">
            @error('max_capacity')<div class="invalid-feedback">{{ $message }}</div>
            @elseif ($isEdit)<div class="form-text">Saat ini terisi {{ $parkingArea->occupied_spots }} slot.</div>@enderror
        </div>

        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $parkingArea->is_active))>
            <label class="form-check-label" for="is_active">Aktif (bisa dipilih untuk kendaraan masuk)</label>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('parking-areas.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
