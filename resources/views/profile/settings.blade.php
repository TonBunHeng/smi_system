@extends('layouts.app')
@section('title', __('Account settings'))
@section('page-head')
<x-page-header :title="__('Account settings')" :subtitle="__('Password and language for your account.')">
  <x-slot:actions><a class="iis-btn iis-btn-secondary" href="{{ route('profile.show') }}">{{ __('My Profile') }}</a></x-slot:actions>
</x-page-header>
@endsection
@section('content')
<div class="iis-grid">
  <form method="post" action="{{ route('profile.password') }}">
    @csrf @method('PUT')
    <x-card :title="__('Change password')">
      <x-field :label="__('Current password')" for="current_password" name="current_password" required>
        <input class="iis-input" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
      </x-field>
      <x-field :label="__('New password')" for="password" name="password" required :help="__('At least 8 characters.')">
        <input class="iis-input" type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
      </x-field>
      <x-field :label="__('Confirm new password')" for="password_confirmation" name="password_confirmation" required>
        <input class="iis-input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" required>
      </x-field>
      <p class="iis-help">{{ __('You will be signed out on other devices and in the mobile app.') }}</p>
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Update password') }}</button></div>
    </x-card>
  </form>
  <form method="post" action="{{ route('preferences') }}">
    @csrf
    <x-card :title="__('Language')">
      <fieldset class="iis-field">
        <legend class="visually-hidden">{{ __('Language') }}</legend>
        @foreach(['km' => 'ខ្មែរ', 'en' => 'English'] as $code => $label)
          <div class="iis-check"><input type="radio" id="lang-{{ $code }}" name="language" value="{{ $code }}" @checked(app()->getLocale() === $code)><label for="lang-{{ $code }}" lang="{{ $code }}">{{ $label }}</label></div>
        @endforeach
      </fieldset>
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Save') }}</button></div>
    </x-card>
  </form>
</div>
@endsection
