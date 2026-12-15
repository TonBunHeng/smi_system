<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ session('theme','light') }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ __('Reset password') }}</title>
<link href="{{ asset('css/app.css') }}" rel="stylesheet">
<link href="{{ asset('css/portal.css') }}" rel="stylesheet">
</head>
<body class="login-page">
<main class="login-panel">
<div class="login-cover">
@include('partials.brand',['name'=>\App\Models\Setting::get('system_name')])
<img class="campus" src="{{ asset('images/campus.svg') }}" alt="">
</div>
<div class="login-form">
<h1>{{ __('Reset password') }}</h1>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route(request()->route('token') ? 'password.update' : 'password.email') }}">
@csrf
<label for="email">{{ __('Email') }}</label>
<input class="fld" name="email" id="email" type="email" required value="{{ old('email', request('email')) }}">
@if(request()->route('token'))
<input type="hidden" name="token" value="{{ request()->route('token') }}">
<label for="password">{{ __('New password') }}</label>
<input class="fld" name="password" id="password" type="password" autocomplete="new-password" minlength="8" required>
<label for="confirm">{{ __('Confirm password') }}</label>
<input class="fld" name="password_confirmation" id="confirm" type="password" autocomplete="new-password" required>
@endif
<button class="btn-blue">{{ request()->route('token') ? __('Reset password') : __('Send reset link') }}</button>
</form>
<a class="login-link" href="{{ route('login') }}">{{ __('Back to login') }}</a>
</div>
</main></body></html>
