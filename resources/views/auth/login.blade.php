<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ session('theme','light') }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  @php($name = \App\Models\Setting::get('system_name'))
  <title>{{ __('Sign in') }} · {{ $name }}</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body class="login-page">
<main class="login-panel">
  <div class="login-cover">
    @include('partials.brand')
    <img class="campus" src="{{ asset('images/campus.svg') }}" alt="">
    <p>{{ __('Smart Internship Management') }}</p>
  </div>
  <div class="login-form">
    <h1>{{ __('Sign in') }}</h1>
    <p>{{ !empty($portal) ? __('Students and supervisors') : __('Administrator') }}</p>
    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if($errors->any())
      <p role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="post" action="{{ route(!empty($portal) ? 'portal.signin' : 'login.store') }}">
      @csrf
      <label for="email">{{ __('Email') }}</label>
      <div class="credential">
        <x-icon name="mail" :size="19"/>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" autocomplete="username" required autofocus>
      </div>
      <label for="password">{{ __('Password') }}</label>
      <div class="credential">
        <x-icon name="lock" :size="19"/>
        <input id="password" type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
        <button type="button" class="reveal" aria-label="{{ __('Show password') }}" aria-pressed="false" aria-controls="password"><x-icon name="eye" :size="19"/></button>
      </div>
      <button class="btn-blue" type="submit">{{ __('Sign in') }} <x-icon name="arrow-right"/></button>
    </form>
    <a class="login-link" href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
    <a class="login-link" href="{{ route(!empty($portal) ? 'login' : 'portal.login') }}">{{ !empty($portal) ? __('Administrator login') : __('Student and supervisor login') }}</a>
    @if(!empty($portal))<a class="login-link" href="{{ route('portal.register') }}">{{ __('Student registration') }}</a>@endif
    @include('partials.preferences')
  </div>
</main>
<script>
  const toggle = document.querySelector('.reveal');
  const password = document.getElementById('password');
  toggle.addEventListener('click', () => {
    const visible = password.type === 'password';
    password.type = visible ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(visible));
  });
</script>
</body>
</html>
