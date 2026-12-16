{{-- Signed-out page shell used through <x-auth-layout> (App\View\Components\AuthLayout). --}}
@php
    $name = \App\Models\Setting::get('system_name');
    $logo = \App\Models\Setting::get('logo');
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $title ? $title.' · ' : '' }}{{ $name }}</title>
  <link rel="stylesheet" href="{{ asset('lib/bootstrap/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/iis.css') }}">
</head>
<body>
<div class="iis-auth">
  <main class="iis-auth-main">
    <header class="iis-auth-brand">
      <span class="iis-brand-mark">@if($logo)<img src="{{ asset('storage/'.$logo) }}" alt="">@else<x-icon name="cap" :size="24"/>@endif</span>
      <h1>{{ $name }}</h1>
      <p>{{ __('Internship Information System') }}</p>
    </header>
    <div class="iis-auth-card">
      <h2>{{ $heading ?? $title }}</h2>
      @if($subheading)<p>{{ $subheading }}</p>@endif
      @if(session('success'))<div class="iis-alert iis-alert-success" role="status" data-autohide>{{ session('success') }}</div>@endif
      @if(session('notice'))<div class="iis-alert iis-alert-info" role="status">{{ session('notice') }}</div>@endif
      @if($errors->any())<div class="iis-alert iis-alert-danger" role="alert">{{ $errors->first() }}</div>@endif
      {{ $slot }}
      <form method="post" action="{{ route('preferences') }}" class="iis-lang">
        @csrf
        <button class="iis-btn iis-btn-secondary iis-btn-sm" name="language" value="km" @if(app()->getLocale() === 'km') aria-pressed="true" @endif lang="km">ខ្មែរ</button>
        <button class="iis-btn iis-btn-secondary iis-btn-sm" name="language" value="en" @if(app()->getLocale() === 'en') aria-pressed="true" @endif lang="en">English</button>
      </form>
    </div>
    <p class="iis-auth-note"><small>{{ __('Authorized users only. Activity in this system is recorded.') }}</small></p>
  </main>
</div>
@if(session('success'))<x-alert-autohide/>@endif
@stack('scripts')
</body>
</html>
