@extends('layouts.auth')
@use('App\Support\Khmer')
@section('title', __('Verify a certificate'))
@section('heading', __('Verify a certificate'))
@section('subheading', __('Enter the serial number printed on the certificate, or scan its QR code.'))
@section('content')
<form method="get" action="{{ route('certificates.verify') }}" class="mb-3">
  <x-field :label="__('Serial number')" for="serial" name="serial">
    <input class="iis-input" id="serial" name="serial" value="{{ $serial }}" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" autocomplete="off" spellcheck="false">
  </x-field>
  <button class="iis-btn w-100 mt-2" type="submit">{{ __('Check') }}</button>
</form>
@if($serial !== '')
  @if(! $certificate)
    <div class="iis-alert iis-alert-danger" role="alert">{{ __('No certificate has this serial number. Check the number and try again.') }}</div>
  @elseif(! $certificate->isValid())
    <div class="iis-alert iis-alert-danger" role="alert"><strong>{{ __('This certificate has been revoked.') }}</strong> {{ __('Revoked on :date.', ['date' => Khmer::date($certificate->revoked_at)]) }}</div>
  @else
    <div class="iis-alert iis-alert-success" role="status"><strong>{{ __('This certificate is genuine.') }}</strong></div>
  @endif
  @if($certificate)
    <dl class="iis-dl">
      <dt>{{ __('Student') }}</dt><dd>{{ $certificate->details['intern'] ?? '—' }}</dd>
      <dt>{{ __('Program') }}</dt><dd>{{ $certificate->details['program'] ?? '—' }}</dd>
      <dt>{{ __('Company / Organization') }}</dt><dd>{{ $certificate->details['company'] ?? '—' }}</dd>
      <dt>{{ __('Issued on') }}</dt><dd>{{ Khmer::date($certificate->created_at) }}</dd>
    </dl>
  @endif
@endif
@endsection
