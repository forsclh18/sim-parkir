@forelse ($areas as $area)
    @php $tone = $area->isFull() ? 'danger' : ($area->occupancy_percent >= 80 ? 'warning' : 'success'); @endphp
    <div class="{{ $loop->last ? '' : 'mb-3' }}">
        <div class="d-flex justify-content-between">
            <span class="fw-semibold"><i class="pk-dot me-2" style="background:var(--bs-{{ $tone }})"></i>{{ $area->area_name }}</span>
            <span class="small pk-muted">{{ $area->occupied_spots }} / {{ $area->max_capacity }}</span>
        </div>
        <div class="progress mt-1" role="progressbar" aria-valuenow="{{ $area->occupancy_percent }}" aria-valuemin="0" aria-valuemax="100" style="height:7px">
            <div class="progress-bar bg-{{ $tone }}" style="width: {{ $area->occupancy_percent }}%"></div>
        </div>
    </div>
@empty
    <p class="pk-muted mb-0">Belum ada area parkir aktif.</p>
@endforelse
