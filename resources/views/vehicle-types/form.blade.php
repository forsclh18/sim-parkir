@extends('layouts.app')

@php $isEdit = $vehicleType->exists; @endphp
@section('title', $isEdit ? 'Ubah jenis kendaraan' : 'Tambah jenis kendaraan')
@section('page-title', $isEdit ? 'Ubah jenis kendaraan' : 'Tambah jenis kendaraan')

@section('content')
@php use App\Enums\FareType; @endphp
<div class="row"><div class="col-xl-8">
<div class="card"><div class="card-body p-4">
    <form method="POST" action="{{ $isEdit ? route('vehicle-types.update', $vehicleType) : route('vehicle-types.store') }}" novalidate>
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label for="name" class="form-label">Nama jenis kendaraan</label>
                <input type="text" id="name" name="name" value="{{ old('name', $vehicleType->name) }}" maxlength="50" required
                       class="form-control @error('name') is-invalid @enderror" placeholder="Contoh: Motor">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="code" class="form-label">Kode tiket</label>
                <input type="text" id="code" name="code" value="{{ old('code', $vehicleType->code) }}" maxlength="5" required
                       class="form-control text-uppercase @error('code') is-invalid @enderror" placeholder="M">
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">Awalan nomor tiket, mis. M-20261012-0001.</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="fare_type" class="form-label">Skema tarif</label>
                <select id="fare_type" name="fare_type" class="form-select @error('fare_type') is-invalid @enderror">
                    @foreach (FareType::cases() as $ft)
                        <option value="{{ $ft->value }}" @selected(old('fare_type', $vehicleType->fare_type?->value) === $ft->value)>{{ $ft->label() }}</option>
                    @endforeach
                </select>
                @error('fare_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="grace_period_minutes" class="form-label">Gratis (menit pertama)</label>
                <input type="number" min="0" max="240" id="grace_period_minutes" name="grace_period_minutes"
                       value="{{ old('grace_period_minutes', $vehicleType->grace_period_minutes) }}"
                       class="form-control @error('grace_period_minutes') is-invalid @enderror">
                @error('grace_period_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="base_fare" class="form-label" id="baseFareLabel">Tarif awal</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="number" min="0" step="500" id="base_fare" name="base_fare" value="{{ old('base_fare', $vehicleType->base_fare ?? 0) }}"
                           class="form-control @error('base_fare') is-invalid @enderror">
                    @error('base_fare')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-text" id="baseFareHelp">Dikenakan untuk jam pertama.</div>
            </div>
            <div class="col-md-6" id="hourlyGroup">
                <label for="hourly_fare" class="form-label">Tarif jam berikutnya</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="number" min="0" step="500" id="hourly_fare" name="hourly_fare" value="{{ old('hourly_fare', $vehicleType->hourly_fare ?? 0) }}"
                           class="form-control @error('hourly_fare') is-invalid @enderror">
                    @error('hourly_fare')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="col-md-6" id="maxGroup">
                <label for="max_daily_fare" class="form-label">Tarif maksimal per hari</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="number" min="1" step="500" id="max_daily_fare" name="max_daily_fare" value="{{ old('max_daily_fare', $vehicleType->max_daily_fare) }}"
                           class="form-control @error('max_daily_fare') is-invalid @enderror" placeholder="Kosongkan = tanpa batas">
                    @error('max_daily_fare')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="col-md-6">
                <label for="lost_ticket_penalty" class="form-label">Denda tiket hilang</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="number" min="0" step="1000" id="lost_ticket_penalty" name="lost_ticket_penalty" value="{{ old('lost_ticket_penalty', $vehicleType->lost_ticket_penalty ?? 0) }}"
                           class="form-control @error('lost_ticket_penalty') is-invalid @enderror">
                    @error('lost_ticket_penalty')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="col-12">
                <input type="hidden" name="is_active" value="0">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $vehicleType->is_active))>
                    <label class="form-check-label" for="is_active">Aktif (muncul di form kendaraan masuk dan landing page)</label>
                </div>
            </div>
        </div>

        @if ($isEdit)
            <div class="alert alert-warning mt-4 mb-0">
                Perubahan tarif juga berlaku untuk kendaraan yang saat ini masih parkir, karena biaya dihitung saat kendaraan keluar.
            </div>
        @endif

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('vehicle-types.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection

@push('scripts')
<script>
    const fareType = document.getElementById('fare_type');
    const sync = () => {
        const flat = fareType.value === 'flat';
        document.getElementById('hourlyGroup').classList.toggle('d-none', flat);
        document.getElementById('maxGroup').classList.toggle('d-none', flat);
        document.getElementById('baseFareLabel').textContent = flat ? 'Tarif flat' : 'Tarif awal';
        document.getElementById('baseFareHelp').textContent = flat ? 'Dikenakan sekali per kendaraan masuk.' : 'Dikenakan untuk jam pertama.';
    };
    fareType.addEventListener('change', sync);
    sync();
</script>
@endpush
