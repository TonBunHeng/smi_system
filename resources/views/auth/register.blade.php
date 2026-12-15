@extends('layouts.auth')
@section('title', __('Student registration'))
@section('heading', __('Student registration'))
@section('subheading', __('An administrator reviews every request before the account can sign in.'))
@section('content')
<form method="post" action="{{ route('portal.register') }}" class="iis-form">
  @csrf
  @foreach(['name' => 'Full name', 'email' => 'Email', 'student_id' => 'Student ID', 'password' => 'Password', 'password_confirmation' => 'Confirm password'] as $key => $label)
    <x-field :label="__($label)" :for="$key" :name="$key" :required="$key !== 'student_id'" :help="$key === 'password' ? __('At least 8 characters.') : null">
      @if(str_starts_with($key, 'password'))
        <input class="iis-input" id="{{ $key }}" name="{{ $key }}" type="password" required minlength="8" autocomplete="new-password">
      @else
        <input class="iis-input" id="{{ $key }}" name="{{ $key }}" type="{{ $key === 'email' ? 'email' : 'text' }}" value="{{ old($key) }}" @required($key !== 'student_id') autocomplete="{{ $key === 'email' ? 'email' : ($key === 'name' ? 'name' : 'off') }}" @error($key) aria-invalid="true" @enderror>
      @endif
    </x-field>
  @endforeach
  <button class="iis-btn" type="submit">{{ __('Register') }}</button>
</form>
<div class="iis-auth-links"><a href="{{ route('portal.login') }}">{{ __('Back to login') }}</a></div>
@endsection
