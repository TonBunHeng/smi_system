<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ session('theme','light') }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('Student registration') }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body class="login-page">
<main class="login-panel">
<div class="login-cover">
@include('partials.brand',['name'=>\App\Models\Setting::get('system_name')])
<img class="campus" src="{{ asset('images/campus.svg') }}" alt="">
</div>
<div class="login-form">
<h1>{{ __('Student registration') }}</h1>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('portal.register') }}">
  @csrf
  @foreach(['name'=>'Full name','email'=>'Email','student_id'=>'Student ID','password'=>'Password','password_confirmation'=>'Confirm password'] as $key=>$label)
    <label for="{{ $key }}">{{ __($label) }}</label>
    @if(str_starts_with($key,'password'))
      <input class="fld" id="{{ $key }}" name="{{ $key }}" type="password" required minlength="8" autocomplete="new-password">
    @else
      <input class="fld" id="{{ $key }}" name="{{ $key }}" type="{{ $key==='email'?'email':'text' }}" value="{{ old($key) }}" @required($key!=='student_id')>
    @endif
  @endforeach
  <button class="btn-blue">{{ __('Register') }}</button>
</form>
<a class="login-link" href="{{ route('portal.login') }}">{{ __('Back to login') }}</a>
</div>
</main></body></html>
