@extends('layouts.app')
@section('title',__('Certificate'))
@section('content')
<button class="btn-blue mb-3 d-print-none" onclick="window.print()">{{ __('Print or save PDF') }}</button>
<article class="certificate">
  <x-icon name="cap" :size="58"/>
  <p>{{ \App\Models\Setting::get('system_name') }}</p>
  <h2>{{ __('Certificate of internship completion') }}</h2>
  <p>{{ __('Presented to') }}</p><h3>{{ $details['intern'] }}</h3>
  <p>{{ $details['cohort'] }}</p>
  <strong>{{ $details['program'] }} · {{ $details['company'] }}</strong>
  <p>{{ __('Grade') }} · {{ $details['grade'] }}/100 &nbsp; {{ __('Hours') }} · {{ $details['hours'] }}</p>
  <p>{{ __('Supervisor') }} · {{ $details['supervisor'] }}</p>
  <footer>{{ $certificate->created_at->timezone(config('iis.timezone'))->format('d/m/Y') }} · {{ $certificate->serial }}</footer>
</article>
@endsection
@push('scripts')<style>@page {size:landscape;margin:10mm}</style>@endpush
