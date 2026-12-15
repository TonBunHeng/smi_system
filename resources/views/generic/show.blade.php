@extends('layouts.app')
@use('App\Support\Khmer')
@php
  $program = $item instanceof \App\Models\Program;
  $heading = $program ? __('Program details') : __('Application details');
  $fields = $program ? [
    __('Company') => $item->company?->name,
    __('Department') => $item->department,
    __('Schedule') => $item->employment_type === 'part_time' ? __('Part time') : __('Full time'),
    __('Slots') => $item->slots,
    __('Start date') => Khmer::date($item->start_date),
    __('End date') => Khmer::date($item->end_date),
    __('Description') => $item->description,
  ] : [
    __('Student') => $item->intern?->name,
    __('Company') => $item->program?->company?->name,
    __('Supervisors') => $item->supervisor?->name,
    __('Application date') => Khmer::date($item->applied_at),
    __('Notes') => $item->notes,
  ];
@endphp
@section('title', $heading)
@section('content')
<a class="back-btn" href="{{ route($program ? 'programs.index' : 'registrations.applications') }}"><x-icon name="arrow-left" :size="18"/> {{ __('Back') }}</a>
<section class="box">
  <div class="show-head">
    <span class="symbol"><x-icon :name="$program ? 'case' : 'file'"/></span>
    <h3>{{ $program ? $item->title : $item->program?->title }}</h3>
    <span class="pill pill-{{ $item->status }}">{{ ['approved'=>__('Approved'),'completed'=>__('Completed')][$item->status] ?? Khmer::status($item->status) }}</span>
  </div>
  <div class="info-grid">
    @foreach($fields as $label => $value)
      <div><span class="lbl">{{ $label }}</span><span class="val">{{ $value ?? '—' }}</span></div>
    @endforeach
  </div>
</section>
@endsection
