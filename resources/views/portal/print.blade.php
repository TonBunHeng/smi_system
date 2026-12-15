@extends('layouts.app')
@use('App\Support\Khmer')
@section('title', __('Certificate'))
@section('page-head')
<x-page-header :title="__('Certificate')" :subtitle="$details['intern'].' · '.$details['program']">
  <x-slot:actions>
    <a class="iis-btn iis-btn-secondary" href="{{ $certificate->verifyUrl() }}" target="_blank" rel="noopener">{{ __('Public verification page') }}</a>
    @if($certificate->isValid())<button type="button" class="iis-btn" onclick="window.print()"><x-icon name="file" :size="16"/> {{ __('Print or save PDF') }}</button>@endif
  </x-slot:actions>
</x-page-header>
@endsection
@section('content')
@unless($certificate->isValid())
  <div class="iis-alert iis-alert-danger" role="alert">{{ __('This certificate was revoked on :date.', ['date' => Khmer::date($certificate->revoked_at)]) }} {{ $certificate->revoked_reason }}</div>
@endunless
<article class="certificate @unless($certificate->isValid()) revoked @endunless">
  <x-icon name="cap" :size="58"/>
  <p>{{ \App\Models\Setting::get('system_name') }}</p>
  <h2>{{ __('Certificate of internship completion') }}</h2>
  <p>{{ __('Presented to') }}</p><h3>{{ $details['intern'] }}</h3>
  <p>{{ $details['cohort'] }}</p>
  <strong>{{ $details['program'] }} · {{ $details['company'] }}</strong>
  <p>{{ __('Grade') }} · {{ $details['grade'] }}/100 &nbsp; {{ __('Hours') }} · {{ $details['hours'] }}</p>
  <p>{{ __('Supervisor') }} · {{ $details['supervisor'] }}</p>
  <footer>
    <div class="certificate-qr" aria-hidden="true">{!! $qr !!}</div>
    <div>{{ $certificate->created_at->timezone(config('iis.timezone'))->format(config('iis.date_format')) }}<br>{{ __('Serial') }} {{ $certificate->serial }}<br><small>{{ __('Verify at :url', ['url' => route('certificates.verify')]) }}</small></div>
  </footer>
</article>
@endsection
@push('scripts')<style>@page {size: landscape; margin: 10mm}</style>@endpush
