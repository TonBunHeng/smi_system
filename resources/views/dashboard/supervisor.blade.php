@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Status')
@section('title', __('Dashboard'))
@section('page-head')
<x-page-header :title="__('Welcome, :name', ['name' => auth()->user()->name])" :subtitle="Khmer::date(now())"/>
@endsection
@section('content')
<div class="iis-stats iis-stats-6">
  <x-stat :label="__('Assigned students')" :value="Khmer::digits($stats['students'])" :href="route('portal.index')"/>
  <x-stat :label="__('Checked in today')" :value="Khmer::digits($stats['present']).' / '.Khmer::digits($stats['students'])" :href="route('attendance.index')" tone="navy"/>
  <x-stat :label="__('Reports awaiting review')" :value="Khmer::digits($stats['reports'])" :href="route('submissions.index')" :tone="$stats['reports'] ? 'warning' : null"/>
  <x-stat :label="__('Documents awaiting review')" :value="Khmer::digits($stats['documents'])" :href="route('documents.index', ['status' => 'submitted'])" :tone="$stats['documents'] ? 'warning' : null"/>
  <x-stat :label="__('Evaluations due')" :value="Khmer::digits($stats['evaluations'])" :hint="__('Placements past 80% without an evaluation')" :href="route('evaluations.index')" tone="info"/>
  <x-stat :label="__('Needing attention')" :value="Khmer::digits($stats['attention'])" :href="route('progress.index', ['attention' => 1])" :tone="$stats['attention'] ? 'danger' : null"/>
</div>

<div class="iis-grid iis-grid-aside">
  <x-card :title="__('My students')" flush>
    <x-slot:actions><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('progress.index') }}">{{ __('Internship Monitoring') }}</a></x-slot:actions>
    @if($rows->isEmpty())
      <x-empty :title="__('No students are assigned to you')" :message="__('Students appear here when the internship office assigns you as their supervisor.')"/>
    @else
      <div class="iis-table-wrap">
        <table class="iis-table stack">
          <thead><tr><th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Period elapsed') }}</th><th scope="col">{{ __('Last attendance') }}</th><th scope="col">{{ __('Weekly reports') }}</th></tr></thead>
          <tbody>
          @foreach($rows as $p)
            <tr>
              <td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $p) }}">{{ $p->intern->name }}</a><span class="sub">{{ $p->program->title }}</span>
                @if($p->issues)<ul class="iis-issues">@foreach($p->issues as $issue)<li>{{ $issue }}</li>@endforeach</ul>@endif</td>
              <td data-label="{{ __('Period elapsed') }}">
                <div class="iis-progress" role="progressbar" aria-valuenow="{{ $p->elapsed }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Period elapsed') }}"><span style="width: {{ $p->elapsed }}%"></span></div>
                <span class="sub">{{ Khmer::digits($p->elapsed) }}%</span></td>
              <td data-label="{{ __('Last attendance') }}" class="text-nowrap">{{ $p->last_attended ? Khmer::date($p->last_attended) : '—' }}</td>
              <td data-label="{{ __('Weekly reports') }}" class="num">{{ Khmer::digits($p->weekly_sent) }} / {{ Khmer::digits(max($p->weeks_due, $p->weekly_sent)) }}</td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </x-card>

  <div class="iis-stack">
    <x-card :title="__('Upcoming')" flush>
      <x-slot:actions><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('calendar.index') }}">{{ __('Internship Schedule') }}</a></x-slot:actions>
      @if($events->isEmpty())
        <x-empty :title="__('Nothing scheduled')"/>
      @else
        <ul class="iis-list">
          @foreach($events as $event)
            <li><span>{{ $event->title }}</span><span class="sub">{{ $event->registration?->intern?->name }}</span><time class="sub" datetime="{{ $event->starts_at->toIso8601String() }}">{{ Khmer::datetime($event->starts_at) }}</time></li>
          @endforeach
        </ul>
      @endif
    </x-card>
    <x-card :title="__('Announcements')" flush>
      <x-slot:actions><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('announcements.board') }}">{{ __('View all') }}</a></x-slot:actions>
      @if($notices->isEmpty())
        <x-empty :title="__('No announcements')"/>
      @else
        <ul class="iis-list">
          @foreach($notices as $notice)
            <li><span>{{ $notice->title }}</span><span class="sub">{{ Str::limit($notice->body, 110) }}</span><time class="sub">{{ Khmer::date($notice->published_at) }}</time></li>
          @endforeach
        </ul>
      @endif
    </x-card>
  </div>
</div>
@endsection
