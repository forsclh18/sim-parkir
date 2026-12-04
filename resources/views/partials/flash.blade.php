@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
    @if (session($key))
        <div class="alert alert-{{ $type }} alert-dismissible fade show" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
@endforeach

{{-- Error umum yang tidak menempel ke satu field (mis. tiket sudah diproses) --}}
@if ($errors->has('ticket'))
    <div class="alert alert-danger" role="alert">{{ $errors->first('ticket') }}</div>
@endif
