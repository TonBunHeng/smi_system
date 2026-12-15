@extends('layouts.app')
@use('App\Models\Setting')
@section('title', __('System Settings'))
@section('page-head')
<x-page-header :title="__('System Settings')" :subtitle="__('Institution details, language, dates and notifications for the whole system.')"/>
@endsection
@section('content')
<form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
  @csrf
  <div class="iis-grid">
    <x-card :title="__('Institution')">
      <x-field :label="__('System name')" for="system_name" name="system_name" required :help="__('Shown in the sidebar, page titles and emails.')">
        <input class="iis-input" id="system_name" name="system_name" maxlength="80" value="{{ old('system_name', $s['system_name']) }}" required>
      </x-field>
      <x-field :label="__('Official institution name')" for="institution_name" name="institution_name" :help="__('Printed on certificates and exported reports. Leave empty to use the system name.')">
        <input class="iis-input" id="institution_name" name="institution_name" maxlength="160" value="{{ old('institution_name', $s['institution_name']) }}">
      </x-field>
      <x-field :label="__('Address')" for="institution_address" name="institution_address">
        <input class="iis-input" id="institution_address" name="institution_address" maxlength="255" value="{{ old('institution_address', $s['institution_address']) }}">
      </x-field>
      <div class="iis-grid">
        <x-field :label="__('Phone')" for="institution_phone" name="institution_phone">
          <input class="iis-input" type="tel" id="institution_phone" name="institution_phone" maxlength="40" value="{{ old('institution_phone', $s['institution_phone']) }}">
        </x-field>
        <x-field :label="__('Email')" for="institution_email" name="institution_email">
          <input class="iis-input" type="email" id="institution_email" name="institution_email" maxlength="120" value="{{ old('institution_email', $s['institution_email']) }}">
        </x-field>
      </div>
      <x-field :label="__('Logo')" for="logo" name="logo" :help="__('JPG, PNG or WEBP, up to 2 MB.')">
        <div class="iis-logo-field">
          @if($s['logo'])<img src="{{ asset('storage/'.$s['logo']) }}" alt="{{ __('Current logo') }}">@endif
          <input class="iis-input" type="file" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp">
        </div>
      </x-field>
    </x-card>

    <div class="iis-stack">
      <x-card :title="__('Language and dates')">
        <x-field :label="__('Default language')" for="language" name="language" required :help="__('Each person can still switch language for their own session.')">
          <select class="iis-select" id="language" name="language" required>
            <option value="km" lang="km" @selected(old('language', $s['language']) === 'km')>ខ្មែរ</option>
            <option value="en" lang="en" @selected(old('language', $s['language']) === 'en')>English</option>
          </select>
        </x-field>
        <x-field :label="__('Date format')" for="date_format" name="date_format" required>
          <select class="iis-select" id="date_format" name="date_format" required>
            @foreach(Setting::DATE_FORMATS as $key => $label)<option value="{{ $key }}" @selected(old('date_format', $s['date_format']) === $key)>{{ __($label) }} · {{ $key === 'numeric' ? '15/12/2026' : '15 Dec 2026' }}</option>@endforeach
          </select>
        </x-field>
        <x-field :label="__('Current academic year')" for="academic_year_id" name="academic_year_id" :help="__('Shown as the current year on the Academic Years page.')">
          <select class="iis-select" id="academic_year_id" name="academic_year_id">
            <option value="">{{ __('Not set') }}</option>
            @foreach($years as $year)<option value="{{ $year->id }}" @selected(old('academic_year_id', $years->firstWhere('is_current', true)?->id) == $year->id)>{{ $year->name }}</option>@endforeach
          </select>
        </x-field>
      </x-card>
      <x-card :title="__('Notifications')">
        @foreach(['notify_registration' => __('Notify administrators of new registrations and applications'), 'notify_deadline' => __('Remind 7 days before a program ends'), 'notify_weekly' => __('Weekly summary of reports to administrators')] as $key => $label)
          <div class="iis-check mb-2"><input type="checkbox" id="{{ $key }}" name="{{ $key }}" value="1" @checked(old($key, $s[$key]) === '1')><label for="{{ $key }}">{{ $label }}</label></div>
        @endforeach
      </x-card>
    </div>
  </div>
  <div class="iis-form-actions mb-4"><button class="iis-btn" type="submit">{{ __('Save settings') }}</button></div>
</form>

<x-card :title="__('Reset settings')">
  <p class="iis-help">{{ __('Restores these settings to their defaults and clears the administrator notification feed. Users, companies, programs and placements are kept.') }}</p>
  <form method="post" action="{{ route('settings.reset') }}" data-confirm="{{ __('Reset all settings to their defaults?') }}">@csrf<button class="iis-btn iis-btn-danger">{{ __('Reset settings') }}</button></form>
</x-card>
@endsection
