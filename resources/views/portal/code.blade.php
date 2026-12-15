@use('App\Support\Khmer')
@php
  $tz = config('iis.timezone');
  $label = $action === 'in' ? __('Check in') : __('Check out');
@endphp
<x-app-layout :title="__('Attendance QR code')">
<x-slot:header>
<x-page-header :title="__('Attendance QR code')" :subtitle="$placement->intern?->name.' · '.$placement->program?->title">
  <x-slot:actions>
    <a class="iis-btn iis-btn-secondary" href="{{ route('attendance.index') }}">{{ __('Back to attendance') }}</a>
  </x-slot:actions>
</x-page-header>
</x-slot:header>
<x-card class="iis-qr-card">
  <p class="iis-qr-action"><strong>{{ $label }}</strong></p>
  <img class="iis-qr" src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="320" height="320"
    alt="{{ __('QR code to :action for :name', ['action' => mb_strtolower($label), 'name' => $placement->intern?->name]) }}">
  <ol class="iis-qr-steps">
    <li>{{ __('The student signs in on their phone.') }}</li>
    <li>{{ __('They scan this code with the phone camera and confirm.') }}</li>
  </ol>
  <p class="iis-help">
    {{ __('Valid for :minutes minutes, until :time.', ['minutes' => Khmer::digits($minutes), 'time' => Khmer::digits($expires->timezone($tz)->format('H:i'))]) }}
    {{ __('The page shows a new code automatically before it expires.') }}
  </p>
  <a class="iis-btn iis-btn-secondary" href="{{ route('attendance.code', $placement) }}"><x-icon name="refresh" :size="14"/> {{ __('New code now') }}</a>
</x-card>
@push('scripts')
<script>
// Load a fresh code shortly before this one expires.
setTimeout(() => location.reload(), {{ max(10, $minutes * 60 - 15) }} * 1000);
</script>
@endpush
</x-app-layout>
