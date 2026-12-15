@extends('layouts.app')
@use('App\Support\Khmer')
@php
  $me = auth()->user();
  $tz = config('iis.timezone');
  $active = $placements->filter->isActive();
  $canSchedule = ! $me->isStudent() && $active->isNotEmpty() && ($access['create'] ?? false);
  $monthName = (app()->getLocale() === 'en' ? $month->format('F') : Khmer::MONTHS[$month->month]).' '.Khmer::digits($month->year);
  $today = now($tz);
  $agenda = $days->keys()->merge($deadlines->keys())->unique()->sort()->values();
@endphp
@section('title', __('Internship Schedule'))
@section('page-head')
<x-page-header :title="__('Internship Schedule')" :subtitle="__('Meetings, report deadlines and program end dates. Times are shown in Phnom Penh time.')">
  @if($canSchedule)
    <x-slot:actions><button type="button" class="iis-btn" data-dialog="add-event"><x-icon name="plus" :size="16"/> {{ __('Add event') }}</button></x-slot:actions>
  @endif
</x-page-header>
@endsection
@section('content')
<div class="iis-grid iis-grid-aside">
  <x-card>
    <x-slot:actions>
      <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('calendar.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="{{ __('Previous month') }}"><x-icon name="chevron-left" :size="16"/></a>
      <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('calendar.index') }}">{{ __('Today') }}</a>
      <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('calendar.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="{{ __('Next month') }}"><x-icon name="chevron-right" :size="16"/></a>
    </x-slot:actions>
    <h2 class="iis-calendar-title">{{ $monthName }}</h2>
    <div class="iis-calendar" role="grid" aria-label="{{ $monthName }}">
      @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)<div class="dow" role="columnheader">{{ __($day) }}</div>@endforeach
      @for($n = 1; $n <= $month->daysInMonth; $n++)
        @php($count = count($days[$n] ?? []) + count($deadlines[$n] ?? []))
        <div role="gridcell" @class(['day', 'today' => $month->copy()->day($n)->isSameDay($today), 'busy' => $count]) @if($n === 1) style="grid-column-start: {{ $month->dayOfWeekIso }}" @endif>
          @if($count)<a href="#day-{{ $n }}">{{ Khmer::digits($n) }}<span class="dot" aria-hidden="true"></span><span class="visually-hidden"> · {{ trans_choice(':count event|:count events', $count, ['count' => $count]) }}</span></a>@else<span>{{ Khmer::digits($n) }}</span>@endif
        </div>
      @endfor
    </div>
  </x-card>

  <x-card :title="__('Agenda')">
    @forelse($agenda as $day)
      @php($date = $month->copy()->day($day))
      <h3 id="day-{{ $day }}" class="iis-agenda-day">{{ Khmer::date($date) }}</h3>
      <ul class="iis-agenda">
        @foreach($days[$day] ?? [] as $event)
          <li>
            <span class="time">{{ Khmer::digits($event->starts_at->timezone($tz)->format('H:i')) }}@if($event->ends_at)–{{ Khmer::digits($event->ends_at->timezone($tz)->format('H:i')) }}@endif</span>
            <div>
              <strong>{{ $event->title }}</strong>
              <span class="sub">{{ $event->kind === 'meeting' ? __('Meeting') : __('Report deadline') }}@unless($me->isStudent()) · {{ $event->registration->intern->name }}@endunless @if($event->topic) · {{ $event->topic }}@endif</span>
            </div>
            @if(! $me->isStudent() && $event->registration->isActive() && ($access['delete'] ?? false))
              <form action="{{ route('calendar.destroy', $event) }}" method="post" data-confirm="{{ __('Cancel :title?', ['title' => $event->title]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Cancel event') }}<span class="visually-hidden"> {{ $event->title }}</span></button></form>
            @endif
          </li>
        @endforeach
        @foreach($deadlines[$day] ?? [] as $p)
          <li><span class="time">—</span><div><strong>{{ __('Program ends') }}</strong><span class="sub">{{ $p->program->title }} · {{ $p->program->company->name }}</span></div></li>
        @endforeach
      </ul>
    @empty
      <x-empty :title="__('No scheduled events.')" :message="__('Nothing is planned for this month.')"/>
    @endforelse
  </x-card>
</div>

@if($canSchedule)
<dialog class="iis-dialog iis-dialog-wide" id="add-event" aria-labelledby="add-event-title" @if($errors->any()) data-open @endif>
  <form method="post" action="{{ route('calendar.store') }}">
    @csrf
    <h2 id="add-event-title">{{ __('Add event') }}</h2>
    <div class="iis-dialog-body">
      <x-field :label="__('Student')" for="event-registration" name="registration_id" required>
        <select class="iis-select" id="event-registration" name="registration_id" required>
          <option value="">{{ __('Select student') }}</option>
          @foreach($active as $p)<option value="{{ $p->id }}" @selected(old('registration_id') == $p->id)>{{ $p->intern->name }} · {{ $p->program->title }}</option>@endforeach
        </select>
      </x-field>
      <div class="iis-grid">
        <x-field :label="__('Type')" for="event-kind" name="kind" required>
          <select class="iis-select" id="event-kind" name="kind"><option value="meeting">{{ __('Meeting') }}</option><option value="deadline" @selected(old('kind') === 'deadline')>{{ __('Report deadline') }}</option></select>
        </x-field>
        <x-field :label="__('Title')" for="event-title" name="title" required><input class="iis-input" id="event-title" name="title" value="{{ old('title') }}" maxlength="150" required></x-field>
      </div>
      <x-field :label="__('Topic or location')" for="event-topic" name="topic"><input class="iis-input" id="event-topic" name="topic" value="{{ old('topic') }}" maxlength="190"></x-field>
      <div class="iis-grid">
        <x-field :label="__('Start')" for="event-start" name="starts_at" required><input class="iis-input" type="datetime-local" id="event-start" name="starts_at" value="{{ old('starts_at') }}" required></x-field>
        <x-field :label="__('End')" for="event-end" name="ends_at"><input class="iis-input" type="datetime-local" id="event-end" name="ends_at" value="{{ old('ends_at') }}"></x-field>
      </div>
    </div>
    <div class="iis-form-actions">
      <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
      <button type="submit" class="iis-btn">{{ __('Save') }}</button>
    </div>
  </form>
</dialog>
@endif
@endsection
