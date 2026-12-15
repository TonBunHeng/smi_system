@use('App\Support\Khmer')
@php
  $tz = config('iis.timezone');
  $label = $action === 'in' ? __('Check in') : __('Check out');
@endphp
<x-app-layout :title="$label">
<x-slot:header>
<x-page-header :title="$label" :subtitle="__('Confirm your attendance with the code your supervisor showed you.')"/>
</x-slot:header>
@error('attendance')<div class="iis-alert iis-alert-danger" role="alert">{{ $message }}</div>@enderror
<x-card class="iis-qr-card">
  <dl class="iis-dl text-start">
    <dt>{{ __('Student') }}</dt><dd>{{ $placement->intern?->name }}</dd>
    <dt>{{ __('Program') }}</dt><dd>{{ $placement->program?->title }}<span class="sub">{{ $placement->program?->company?->name }}</span></dd>
    <dt>{{ __('Time') }}</dt><dd>{{ Khmer::datetime(now($tz)) }}</dd>
  </dl>
  <form method="post" action="{{ request()->fullUrl() }}" class="mt-3">
    @csrf
    <button class="iis-btn iis-btn-lg" type="submit">{{ $label }}</button>
  </form>
  <p class="iis-help mt-3">{{ __('This link works until :time. If it has expired, ask for a new code.', ['time' => Khmer::digits($expires->timezone($tz)->format('H:i'))]) }}</p>
</x-card>
</x-app-layout>
