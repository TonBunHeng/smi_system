@extends('layouts.auth')
@section('title', __('Sign in'))
@section('heading', __('Sign in'))
@section('subheading', !empty($portal) ? __('Students and supervisors') : __('Administrators'))
@section('content')
<form method="post" action="{{ route(!empty($portal) ? 'portal.signin' : 'login.store') }}" class="iis-form">
  @csrf
  <x-field :label="__('Email')" for="email" name="email" required>
    <input class="iis-input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
  </x-field>
  <x-field :label="__('Password')" for="password" name="password" required>
    <input class="iis-input" id="password" type="password" name="password" autocomplete="current-password" required>
  </x-field>
  <label class="iis-check"><input type="checkbox" id="showPassword"> {{ __('Show password') }}</label>
  <button class="iis-btn" type="submit">{{ __('Sign in') }}</button>
</form>
<div class="iis-auth-links">
  <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
  <a href="{{ route(!empty($portal) ? 'login' : 'portal.login') }}">{{ !empty($portal) ? __('Administrator login') : __('Student and supervisor login') }}</a>
  @if(!empty($portal))<a href="{{ route('portal.register') }}">{{ __('Student registration') }}</a>@endif
</div>
@push('scripts')
<script>
document.getElementById('showPassword').addEventListener('change', event => {
  document.getElementById('password').type = event.target.checked ? 'text' : 'password';
});
</script>
@endpush
@endsection
