<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@php $appName = \App\Models\Setting::get('app_name', config('app.name')); @endphp
<title>@hasSection('title')@yield('title') | {{ $appName }}@else{{ $appName }}@endif</title>

@php $favicon = \App\Support\Branding::faviconUrl(); @endphp
@if ($favicon)
    <link rel="icon" href="{{ $favicon }}">
@else
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%235b47d6'/%3E%3Ctext x='32' y='45' font-family='Arial,sans-serif' font-size='38' font-weight='700' text-anchor='middle' fill='white'%3EP%3C/text%3E%3C/svg%3E">
@endif

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

@vite(['resources/sass/app.scss', 'resources/js/app.js'])
<link href="{{ asset('css/parkir.css') }}?v={{ filemtime(public_path('css/parkir.css')) }}" rel="stylesheet">
@stack('styles')
