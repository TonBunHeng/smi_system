@extends('layouts.app')
@section('title',__('Dashboard'))
@section('mainclass','pg-dash')
@section('content')
@php
    $metrics = [
        ['interns', 'cap', __('Total students'), 'mint'],
        ['supervisors', 'users', __('Supervisors'), 'blue'],
        ['companies', 'building', __('Partner companies'), 'purple'],
        ['programs', 'case', __('Open programs'), 'sky'],
        ['pending', 'clock', __('Awaiting approval'), 'amber'],
    ];
    $step = max(1, ceil($chart->max('value') / 4));
    $palette = ['#09998e', '#6473df', '#f5ae4f', '#e57a90', '#3b9cdf', '#a476cd'];
    $acc = 0;
    $stops = [];
    foreach ($depts as $i => $d) {
        $end = $i === $depts->count() - 1 ? 100 : $acc + $d['pct'];
        $stops[] = $palette[$i % count($palette)].' '.$acc.'% '.$end.'%';
        $acc = $end;
    }
@endphp
<div class="dash-cards">
  @foreach($metrics as [$key, $icon, $label, $tone])
    <div class="dash-card">
      <span class="symbol {{ $tone }}"><x-icon :name="$icon" :size="23"/></span>
      <div><span>{{ $label }}</span><strong>{{ number_format($stats[$key]) }}</strong></div>
    </div>
  @endforeach
</div>
<div class="dash-grid">
  <section class="box chart-box">
    <div class="section-heading"><h2>{{ __('Monthly registrations') }}</h2><span>{{ __('Last 7 months') }}</span></div>
    <div class="histogram">
      @for($tick = 0; $tick <= 4; $tick++)
        <div class="gridline" style="bottom:{{ $tick * 25 }}%"><span>{{ $tick * $step }}</span></div>
      @endfor
      @foreach($chart as $entry)
        <div class="column">
          <div class="bar" style="height:{{ $entry['value'] * 25 / $step }}%">
            <span>{{ $entry['value'] }}</span>
          </div>
          <small>{{ $entry['label'] }}</small>
        </div>
      @endforeach
    </div>
  </section>
  <section class="box dept-box">
    <h2>{{ __('Students by department') }}</h2>
    <div class="pie-row">
      <div class="donut" aria-hidden="true" @if($stops) style="background:conic-gradient({{ implode(', ', $stops) }})" @endif>
        <span><x-icon name="cap" :size="36"/></span>
      </div>
      <div class="legend">
        @forelse($depts as $i => $d)
          <div><i style="background:{{ $palette[$i % count($palette)] }}"></i>{{ $d['name'] }}<strong>{{ $d['pct'] }}%</strong></div>
        @empty
          <span class="muted">{{ __('No data yet') }}</span>
        @endforelse
      </div>
    </div>
  </section>
  <section class="box">
    <h2>{{ __('Recent activity') }}</h2>
    <ul class="events">
      @if($newIntern)<li><span class="symbol mint"><x-icon name="user-check"/></span><span>{{ __('Student') }} <strong>{{ $newIntern->name }}</strong> {{ __('registered') }}</span></li>@endif
      @if($newProgram)<li><span class="symbol blue"><x-icon name="case"/></span><span>{{ __('New program') }} <strong>{{ $newProgram->title }}</strong></span></li>@endif
      <li><span class="symbol purple"><x-icon name="file"/></span><span>{{ __('Total reports') }} <strong>{{ $reports }}</strong></span></li>
    </ul>
  </section>
  <section class="box deadlines">
    <h2>{{ __('Upcoming deadlines') }}</h2>
    <ul class="events">
      <li><span class="symbol coral"><x-icon name="clock"/></span>{{ __('Within 7 days') }}<strong>{{ $soon }}</strong></li>
      <li><span class="symbol amber"><x-icon name="calendar-check"/></span>{{ __('8 to 30 days') }}<strong>{{ $later }}</strong></li>
    </ul>
  </section>
</div>
@endsection
