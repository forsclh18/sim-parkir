@php
    $logo     = \App\Support\Branding::logoUrl();
    $brand    = \App\Models\Setting::get('app_name', config('app.name'));
    $showName = ! $logo || \App\Support\Branding::showName();
@endphp
@if ($logo)<img src="{{ $logo }}" alt="{{ $showName ? '' : $brand }}" class="pk-logo">@else<span class="pk-mark" aria-hidden="true">P</span>@endif
@if ($showName)<span class="{{ $nameClass ?? 'name' }}">{{ $brand }}</span>@endif
