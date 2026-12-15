@extends('layouts.app')
@section('title',__('Attendance'))
@section('content')
<section class="box text-center">
<h2>{{ $action==='in'?__('Check in'):__('Check out') }} · {{ $placement->intern->name }}</h2>
<img class="qr" src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" alt="QR">
<p>{{ __('Scan with the student’s phone. Valid for five minutes.') }}</p>
<p class="muted">{{ $placement->program->title }}</p>
<a class="btn-line mt-3" href="{{ route('attendance.code',$placement) }}">{{ __('Refresh code') }}</a>
</section>
@endsection
