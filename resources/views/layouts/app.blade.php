{{-- Page shell used through <x-app-layout> (App\View\Components\AppLayout). --}}
@php
    $user = auth()->user();
    $name = \App\Models\Setting::get('system_name');
    $pageTitle = trim((string) $title) ?: $name;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $pageTitle }} · {{ $name }}</title>
  <link rel="stylesheet" href="{{ asset('lib/bootstrap/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
  <link rel="stylesheet" href="{{ asset('css/iis.css') }}">
  @stack('head')
</head>
<body>
<a class="visually-hidden-focusable" href="#content">{{ __('Skip to main content') }}</a>
@include('layouts.partials.sidebar')
<div class="iis-main {{ $mainclass }}">
  @include('layouts.partials.header')
  @include('layouts.partials.main')
  @include('layouts.partials.footer')
</div>
@include('layouts.partials.scripts')
@stack('scripts')
</body>
</html>
