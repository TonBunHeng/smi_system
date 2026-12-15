@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Status')
@section('title', __('Dashboard'))
@section('page-head')
<x-page-header :title="__('Welcome, :name', ['name' => $user->name])" :subtitle="collect([$user->student_id, $user->cohort?->label ?? $user->majorRecord?->name ?? $user->major])->filter()->implode(' · ') ?: null"/>
@endsection
@section('content')
@if($todo)
  <div class="iis-alert iis-alert-info" role="status">
    <strong>{{ __('To do') }}</strong>
    <ul class="iis-links mb-0">@foreach($todo as [$label, $url])<li><a href="{{ $url }}">{{ $label }}</a></li>@endforeach</ul>
  </div>
@endif

<div class="iis-grid iis-grid-aside">
  <div class="iis-stack">
    @if($current)
      <x-card :title="__('My internship')">
        <x-slot:actions><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('placements.show', $current) }}">{{ __('View details') }}</a></x-slot:actions>
        <dl class="iis-dl">
          <dt>{{ __('Program') }}</dt><dd>{{ $current->program->title }}<span class="sub">{{ $current->program->company?->name }}</span></dd>
          <dt>{{ __('Supervisor') }}</dt><dd>{{ $current->supervisor?->name ?? __('Not assigned yet') }}</dd>
          <dt>{{ __('Period') }}</dt><dd>{{ Khmer::date($current->program->start_date) }} – {{ Khmer::date($current->program->end_date) }}<span class="sub">{{ trans_choice(':count day left|:count days left', $current->days_left, ['count' => Khmer::digits($current->days_left)]) }}</span></dd>
          <dt>{{ __('Status') }}</dt><dd><x-status :value="$current->status"/></dd>
        </dl>
        <div class="mt-3">
          <div class="d-flex justify-content-between small text-muted mb-1"><span>{{ __('Period elapsed') }}</span><span>{{ Khmer::digits($current->elapsed) }}%</span></div>
          <div class="iis-progress" role="progressbar" aria-valuenow="{{ $current->elapsed }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Period elapsed') }}"><span style="width: {{ $current->elapsed }}%"></span></div>
        </div>
      </x-card>
      <div class="iis-stats">
        <x-stat :label="__('Days attended')" :value="Khmer::digits($current->days)" :hint="__(':hours hours', ['hours' => Khmer::digits($current->hours)])" :href="route('attendance.index')"/>
        <x-stat :label="__('Weekly reports')" :value="Khmer::digits($current->weekly_sent).' / '.Khmer::digits(max($current->weeks_due, $current->weekly_sent))" :hint="__(':count approved', ['count' => Khmer::digits($current->weekly_approved)])" :href="route('submissions.index', ['type' => 'weekly'])" tone="navy"/>
        <x-stat :label="__('Final report')" :value="$current->final_status ? Status::label($current->final_status) : __('Not submitted')" :href="route('submissions.index', ['type' => 'final'])" tone="info"/>
      </div>
      @if($current->issues)
        <div class="iis-alert iis-alert-warning"><ul class="iis-issues mb-0">@foreach($current->issues as $issue)<li>{{ $issue }}</li>@endforeach</ul></div>
      @endif
    @elseif($completed)
      <x-card :title="__('Internship completed')">
        <dl class="iis-dl">
          <dt>{{ __('Program') }}</dt><dd>{{ $completed->program->title }}<span class="sub">{{ $completed->program->company?->name }}</span></dd>
          <dt>{{ __('Final grade') }}</dt><dd>{{ $completed->evaluation ? Khmer::digits($completed->evaluation->grade).'/100' : '—' }}</dd>
        </dl>
        @if($completed->certificate)
          <div class="iis-form-actions"><a class="iis-btn" href="{{ route('certificates.print', $completed->certificate) }}">{{ __('View certificate') }}</a></div>
        @endif
      </x-card>
    @else
      <x-card :title="__('My internship')">
        <x-empty :title="__('You do not have a placement yet')" :message="__('Browse the open programs and send an application.')">
          <a class="iis-btn mt-2" href="{{ route('opportunities.index') }}">{{ __('Internship Programs') }}</a>
        </x-empty>
      </x-card>
    @endif

    @if($applications->isNotEmpty())
      <x-card :title="__('Applications in progress')" flush>
        <x-slot:actions><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('my-applications.index') }}">{{ __('My Applications') }}</a></x-slot:actions>
        <ul class="iis-list">
          @foreach($applications as $a)
            <li><span>{{ $a->program->title }}</span><span class="sub">{{ $a->program->company?->name }} · {{ Khmer::date($a->applied_at ?? $a->created_at) }}</span><x-status :value="$a->status"/></li>
          @endforeach
        </ul>
      </x-card>
    @endif
  </div>

  <div class="iis-stack">
    <x-card :title="__('Upcoming')" flush>
      <x-slot:actions><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('calendar.index') }}">{{ __('Internship Schedule') }}</a></x-slot:actions>
      @if($events->isEmpty())
        <x-empty :title="__('Nothing scheduled')"/>
      @else
        <ul class="iis-list">
          @foreach($events as $event)
            <li><span>{{ $event->title }}</span><time class="sub" datetime="{{ $event->starts_at->toIso8601String() }}">{{ Khmer::datetime($event->starts_at) }}</time></li>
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
