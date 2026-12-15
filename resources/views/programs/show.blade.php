@extends('layouts.app')
@use('App\Support\Khmer')
@section('title', $program->title)
@section('page-head')
<x-page-header :title="$program->title" :subtitle="$program->company?->name">
  <x-slot:actions>
    @if($access['edit'])
      <a class="iis-btn iis-btn-secondary" href="{{ route('programs.edit', $program) }}"><x-icon name="edit" :size="16"/> {{ __('Edit') }}</a>
    @endif
    @if($access['delete'] && $registrations->isEmpty())
      <form method="post" action="{{ route('programs.destroy', $program) }}" data-confirm="{{ __('Delete :name?', ['name' => $program->title]) }}">@csrf @method('DELETE')
        <button class="iis-btn iis-btn-danger">{{ __('Delete') }}</button>
      </form>
    @endif
  </x-slot:actions>
</x-page-header>
@endsection
@section('content')
@error('program')<div class="iis-alert iis-alert-danger" role="alert">{{ $message }}</div>@enderror
@if($program->status === 'open' && ! $accepting)
  <div class="iis-alert iis-alert-warning" role="status">{{ __('This program is open but is not accepting applications: it has ended, is full, or its company is not active.') }}</div>
@endif
<div class="iis-stats">
  <x-stat :label="__('Placed')" :value="Khmer::digits($counts['placed'])"/>
  <x-stat :label="__('Places remaining')" :value="Khmer::digits($counts['remaining'])" tone="navy"/>
  <x-stat :label="__('Waiting for review')" :value="Khmer::digits($counts['waiting'])" :tone="$counts['waiting'] ? 'warning' : 'info'"/>
  <x-stat :label="__('Completed internships')" :value="Khmer::digits($counts['completed'])" tone="info"/>
</div>
<div class="iis-grid iis-grid-aside">
  <div class="iis-stack">
    <x-card :title="__('Applications and placements')" flush>
      @if($registrations->isEmpty())
        <x-empty :title="__('No applications yet')"/>
      @else
        <div class="iis-table-wrap">
          <table class="iis-table stack">
            <thead><tr><th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Applied') }}</th><th scope="col">{{ __('Supervisor') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
            <tbody>
            @foreach($registrations as $r)
              <tr>
                <td data-label="{{ __('Student') }}">
                  @if($canViewPlacements && in_array($r->status, \App\Models\Registration::PLACED, true))<a href="{{ route('placements.show', $r) }}">{{ $r->intern?->name ?? '—' }}</a>@else{{ $r->intern?->name ?? '—' }}@endif
                  <span class="sub">{{ $r->intern?->student_id ?? $r->intern?->email }}</span>
                </td>
                <td data-label="{{ __('Applied') }}">{{ Khmer::date($r->created_at) }}</td>
                <td data-label="{{ __('Supervisor') }}">{{ $r->supervisor?->name ?? '—' }}</td>
                <td data-label="{{ __('Status') }}"><x-status :value="$r->status"/></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
        @if($counts['waiting'] && $canViewPlacements)
          <x-slot:footer><span></span><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('registrations.applications') }}">{{ __('Review applications') }}</a></x-slot:footer>
        @endif
      @endif
    </x-card>
    @if($program->description)
      <x-card :title="__('Description')"><div class="iis-notice-body mb-0">{!! nl2br(e($program->description)) !!}</div></x-card>
    @endif
  </div>
  <x-card :title="__('Details')">
    <div class="mb-3"><x-status :value="$program->status"/></div>
    <dl class="iis-dl">
      <dt>{{ __('Company') }}</dt><dd>@if($program->company)<a href="{{ route('companies.show', $program->company) }}">{{ $program->company->name }}</a>@else—@endif</dd>
      <dt>{{ __('Department') }}</dt><dd>{{ $program->department ?: '—' }}</dd>
      <dt>{{ __('Schedule') }}</dt><dd>{{ $program->employment_type === 'part_time' ? __('Part time') : __('Full time') }}</dd>
      <dt>{{ __('Start date') }}</dt><dd>{{ Khmer::date($program->start_date) }}</dd>
      <dt>{{ __('End date') }}</dt><dd>{{ Khmer::date($program->end_date) }}</dd>
      <dt>{{ __('Slots') }}</dt><dd>{{ Khmer::digits($program->slots) }}</dd>
      <dt>{{ __('Created') }}</dt><dd>{{ Khmer::date($program->created_at) }}</dd>
    </dl>
  </x-card>
</div>
@endsection
