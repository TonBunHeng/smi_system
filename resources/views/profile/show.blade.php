@extends('layouts.app')
@use('App\Support\Khmer')
@section('title', __('My Profile'))
@section('page-head')
<x-page-header :title="__('My Profile')" :subtitle="__('Your name, email and role are managed by the internship office. Contact them to change these details.')">
  <x-slot:actions><a class="iis-btn iis-btn-secondary" href="{{ route('profile.settings') }}"><x-icon name="settings" :size="16"/> {{ __('Account settings') }}</a></x-slot:actions>
</x-page-header>
@endsection
@section('content')
<div class="iis-grid iis-grid-aside">
  <div class="iis-stack">
    <x-card :title="__('Account')">
      <div class="iis-profile-head">
        @if($user->avatar)<img class="iis-avatar iis-avatar-lg" src="{{ $user->avatar_url }}" alt="">@else<span class="iis-avatar iis-avatar-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>@endif
        <div><strong>{{ $user->name }}</strong><span class="sub">{{ $user->role_label }}</span></div>
      </div>
      <dl class="iis-dl">
        <dt>{{ __('Email') }}</dt><dd>{{ $user->email }}@if(! $user->hasVerifiedEmail())<span class="sub">{{ __('Email not verified') }}</span>@endif</dd>
        @if($user->isStudent())
          <dt>{{ __('Student ID') }}</dt><dd>{{ $user->student_id ?: '—' }}</dd>
          <dt>{{ __('Department') }}</dt><dd>{{ $user->department?->name ?? '—' }}</dd>
          <dt>{{ __('Major') }}</dt><dd>{{ $user->majorRecord?->name ?? $user->major ?? '—' }}</dd>
          <dt>{{ __('Cohort') }}</dt><dd>{{ $user->cohort?->label ?? '—' }}</dd>
        @endif
        <dt>{{ __('Member since') }}</dt><dd>{{ Khmer::date($user->created_at) }}</dd>
        <dt>{{ __('Last sign-in') }}</dt><dd>{{ $user->last_login_at ? Khmer::datetime($user->last_login_at) : '—' }}</dd>
      </dl>
    </x-card>

    @if($user->isStudent())
      <x-card :title="__('CV')">
        @if($cv)
          <p class="mb-3"><a href="{{ route('profile.cv') }}"><x-icon name="download" :size="14"/> {{ $cv['name'] }}</a> <span class="iis-help d-inline">· {{ Khmer::digits(number_format($cv['size'] / 1048576, 1)) }} MB</span></p>
        @else
          <p class="iis-help">{{ __('No CV uploaded. Companies see your CV when you apply.') }}</p>
        @endif
        <form method="post" action="{{ route('profile.cv.store') }}" enctype="multipart/form-data" class="iis-inline-form">
          @csrf
          <x-field :label="$cv ? __('Replace CV') : __('Upload CV')" for="cv" name="cv" :help="__('PDF, DOCX or DOC, up to 5 MB.')">
            <input class="iis-input" type="file" id="cv" name="cv" accept=".pdf,.doc,.docx" required>
          </x-field>
          <button class="iis-btn" type="submit">{{ __('Upload') }}</button>
        </form>
        @if($cv)
          <form method="post" action="{{ route('profile.cv.destroy') }}" class="mt-2" data-confirm="{{ __('Remove your CV?') }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Remove CV') }}</button></form>
        @endif
      </x-card>
    @endif
  </div>

  <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <x-card :title="__('Contact details')">
      <x-field :label="__('Phone')" for="phone" name="phone">
        <input class="iis-input" id="phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="{{ old('phone', $user->phone) }}">
      </x-field>
      @if($user->isStudent())
        <x-field :label="__('Location')" for="location" name="location">
          <input class="iis-input" id="location" name="location" autocomplete="address-level2" maxlength="120" value="{{ old('location', $user->location) }}">
        </x-field>
        <x-field :label="__('Date of birth')" for="birth_date" name="birth_date">
          <input class="iis-input" id="birth_date" name="birth_date" type="date" autocomplete="bday" value="{{ old('birth_date', $user->birth_date?->format('Y-m-d')) }}">
        </x-field>
      @endif
      <x-field :label="__('Profile photo')" for="avatar" name="avatar" :help="__('JPG, PNG or WEBP, up to 2 MB.')">
        <input class="iis-input" id="avatar" name="avatar" type="file" accept=".jpg,.jpeg,.png,.webp">
      </x-field>
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Save changes') }}</button></div>
    </x-card>
  </form>
</div>
@endsection
