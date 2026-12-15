@extends('layouts.auth')
@section('title', __('Reset password'))
@section('heading', __('Reset password'))
@section('subheading', request()->route('token') ? __('Choose a new password for your account.') : __('Enter your email address to receive a reset link.'))
@section('content')
<form method="post" action="{{ route(request()->route('token') ? 'password.update' : 'password.email') }}" class="iis-form">
  @csrf
  <x-field :label="__('Email')" for="email" name="email" required>
    <input class="iis-input" name="email" id="email" type="email" required autocomplete="email" value="{{ old('email', request('email')) }}">
  </x-field>
  @if(request()->route('token'))
    <input type="hidden" name="token" value="{{ request()->route('token') }}">
    <x-field :label="__('New password')" for="password" name="password" required :help="__('At least 8 characters.')">
      <input class="iis-input" name="password" id="password" type="password" autocomplete="new-password" minlength="8" required>
    </x-field>
    <x-field :label="__('Confirm password')" for="confirm" required>
      <input class="iis-input" name="password_confirmation" id="confirm" type="password" autocomplete="new-password" required>
    </x-field>
  @endif
  <button class="iis-btn" type="submit">{{ request()->route('token') ? __('Reset password') : __('Send reset link') }}</button>
</form>
<div class="iis-auth-links"><a href="{{ route('login') }}">{{ __('Back to login') }}</a></div>
@endsection
