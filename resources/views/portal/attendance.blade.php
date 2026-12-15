@extends('layouts.app')
@section('title',__('Attendance'))
@section('content')
<div class="record-grid">
@foreach($placements->where('status','approved') as $p)
<div class="box record record-head">
  <strong>{{ $p->label }}</strong>
  @if(auth()->user()->role==='intern')
    <form action="{{ route('attendance.punch',$p) }}" method="post">@csrf
      <button class="btn-blue" name="action" value="{{ $p->attendance->isEmpty()?'in':'out' }}"><x-icon name="clock"/> {{ $p->attendance->isEmpty()?__('Check in'):__('Check out') }}</button>
    </form>
  @else
    <a class="btn-line" href="{{ route('attendance.code',$p) }}">{{ __('Show QR code') }}</a>
  @endif
</div>
@endforeach
</div>
<section class="box">
<h2>{{ __('Attendance history') }} · {{ __('Phnom Penh time') }}</h2>
@forelse($history as $row)
  <div class="ledger">
    <div><strong>{{ $row->registration->label }}</strong><p class="muted">{{ $row->work_date }} · {{ __($row->method) }}</p></div>
    <div>{{ $row->checked_in->timezone(config('iis.timezone'))->format('H:i') }} — {{ $row->checked_out?->timezone(config('iis.timezone'))->format('H:i') ?? '…' }}</div>
    <span class="pill pill-active">{{ $row->checked_out?$row->hours.' '.__('hours'):__('Checked in') }}</span>
  </div>
@empty <p class="muted">{{ __('No data.') }}</p> @endforelse
{{ $history->links('pagination::bootstrap-5') }}
</section>
@endsection
