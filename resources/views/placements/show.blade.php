@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Services\InternshipLifecycle')
@php
  $p = $placement;
  $me = auth()->user();
  $first = $p->supervisorAssignments->last();
  $count = fn ($type, $status = null) => $reports->where('type', $type)->when($status, fn ($c) => $c->where('status', $status))->sum('total');
  $ready = $p->supervisor_id && $p->evaluation && $count('final', 'approved') > 0;
  $placed = in_array($p->status, \App\Models\Registration::PLACED, true) || ($p->status === 'cancelled' && $p->reviewed_at);
  // [label, when, by whom, note, done]. Records from before the lifecycle may lack a date but are still done.
  $steps = [
      [__('Application sent'), $p->applied_at ?? $p->created_at, null, null, true],
      $p->status === 'rejected'
          ? [__('Rejected'), $p->reviewed_at, $p->reviewer?->name, null, true]
          : [__('Approved'), $p->reviewed_at, $p->reviewer?->name, null, $placed],
      [__('Supervisor assigned'), $first?->assigned_at, $first?->supervisor?->name, null, (bool) $first],
      [__('Started'), $p->started_at, null, $p->started_at ? null : __('The first attendance record starts the placement.'), (bool) $p->started_at],
      [__('Completed and verified'), $p->verified_at ?? $p->completed_at, $p->verifier?->name, null, $p->status === 'completed'],
  ];
  if ($p->status === 'cancelled') {
      $steps[] = [__('Cancelled'), $p->cancelled_at, $p->canceller?->name, $p->cancelled_reason, true];
  }
@endphp
@section('title', $p->intern->name)
@section('page-head')
<x-page-header :title="$p->intern->name" :subtitle="$p->program->title.' · '.$p->program->company->name">
  <x-slot:actions><x-status :value="$p->status"/></x-slot:actions>
</x-page-header>
@endsection
@section('content')
<div class="iis-stats">
  <x-stat :label="__('Days attended')" :value="Khmer::digits($days)"/>
  <x-stat :label="__('Hours')" :value="Khmer::digits($hours)"/>
  <x-stat :label="__('Weekly reports approved')" :value="Khmer::digits($count('weekly', 'approved')).' / '.Khmer::digits($count('weekly'))"/>
  <x-stat :label="__('Final report')" :value="$count('final', 'approved') ? __('Approved') : ($count('final') ? __('Submitted') : __('Not submitted'))" tone="navy"/>
  <x-stat :label="__('Grade')" :value="$p->evaluation?->grade !== null ? Khmer::digits($p->evaluation->grade).' / 100' : '—'" tone="info"/>
</div>

<div class="iis-grid iis-grid-aside">
  <div>
    <x-card :title="__('Placement details')">
      <dl class="iis-dl">
        <dt>{{ __('Student') }}</dt>
        <dd>@if($me->isAdministrator())<a href="{{ route('users.show', $p->intern) }}">{{ $p->intern->name }}</a>@else{{ $p->intern->name }}@endif<span class="sub">{{ $p->intern->email }}</span></dd>
        <dt>{{ __('Student ID') }}</dt><dd>{{ $p->intern->student_id ?: '—' }}</dd>
        <dt>{{ __('Major') }}</dt><dd>{{ $p->intern->majorRecord?->name ?? ($p->intern->major ?: '—') }}</dd>
        <dt>{{ __('Program') }}</dt><dd>{{ $p->program->title }}</dd>
        <dt>{{ __('Company / Organization') }}</dt><dd>{{ $p->program->company->name }}</dd>
        <dt>{{ __('Period') }}</dt><dd>{{ Khmer::date($p->program->start_date) }} – {{ Khmer::date($p->program->end_date) }}</dd>
        <dt>{{ __('Supervisor') }}</dt><dd>{{ $p->supervisor?->name ?? __('Not assigned') }}</dd>
        <dt>{{ __('Cohort') }}</dt><dd>{{ $p->cohort?->label ?? '—' }}</dd>
        <dt>{{ __('Documents') }}</dt><dd>{{ Khmer::digits($documents) }}</dd>
        @if($p->notes && $me->isAdministrator())<dt>{{ __('Notes') }}</dt><dd class="pre-line">{{ $p->notes }}</dd>@endif
      </dl>
    </x-card>

    <x-card :title="__('Internship lifecycle')">
      <ol class="iis-steps">
        @foreach($steps as [$label, $when, $who, $note, $done])
          <li class="{{ $done ? 'done' : '' }}">
            <strong>{{ $label }}</strong>
            <span class="sub">{{ $when ? Khmer::datetime($when) : ($done ? '—' : __('Not yet')) }}@if($who) · {{ $who }}@endif</span>
            @if($note && ($done || $p->isActive()))<span class="sub">{{ $note }}</span>@endif
          </li>
        @endforeach
      </ol>
    </x-card>

    <x-card :title="__('Supervisor history')" flush>
      <div class="iis-table-wrap">
        <table class="iis-table stack">
          <thead><tr><th scope="col">{{ __('Supervisor') }}</th><th scope="col">{{ __('From') }}</th><th scope="col">{{ __('Until') }}</th><th scope="col">{{ __('Assigned by') }}</th></tr></thead>
          <tbody>
          @forelse($p->supervisorAssignments as $row)
            <tr>
              <td data-label="{{ __('Supervisor') }}">{{ $row->supervisor?->name }}</td>
              <td data-label="{{ __('From') }}">{{ Khmer::date($row->assigned_at) }}</td>
              <td data-label="{{ __('Until') }}">{{ $row->ended_at ? Khmer::date($row->ended_at) : __('Current') }}</td>
              <td data-label="{{ __('Assigned by') }}">{{ $row->assigner?->name ?? '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="4"><x-empty :title="__('No supervisor assigned yet')"/></td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </x-card>
  </div>

  <div>
    @if($canEdit && ! in_array($p->status, ['completed', 'cancelled']))
      <x-card :title="__('Actions')">
        @if(in_array($p->status, ['pending', 'under_review', 'rejected']))
          <div class="iis-actions">
            @if($p->status === 'pending')
              <form method="post" action="{{ route('registrations.applications.review', $p) }}">@csrf<button class="iis-btn iis-btn-secondary">{{ __('Start review') }}</button></form>
            @endif
            <form method="post" action="{{ route('registrations.applications.approve', $p) }}" data-confirm="{{ __('Approve the application of :name for :program?', ['name' => $p->intern->name, 'program' => $p->program->title]) }}">@csrf<button class="iis-btn">{{ __('Approve') }}</button></form>
            @if($p->status !== 'rejected')
              <x-reason-action :action="route('registrations.applications.reject', $p)" :label="__('Reject')" :size="null" :required="false" :title="__('Reject application')" :message="__('The student is notified. The reason is kept with the application.')"/>
            @endif
          </div>
        @endif

        @if($p->isActive())
          <form method="post" action="{{ route('supervisor-assignments.store') }}">
            @csrf
            <input type="hidden" name="registration_id" value="{{ $p->id }}">
            <x-field :label="$p->supervisor_id ? __('Change supervisor') : __('Assign supervisor')" for="supervisor_id" name="supervisor_id" required>
              <select class="iis-select" id="supervisor_id" name="supervisor_id" required>
                <option value="">{{ __('Select supervisor') }}</option>
                @foreach($supervisors as $person)<option value="{{ $person->id }}" @selected($p->supervisor_id === $person->id)>{{ $person->name }}</option>@endforeach
              </select>
            </x-field>
            <div class="iis-form-actions"><button class="iis-btn iis-btn-secondary" type="submit">{{ __('Save supervisor') }}</button></div>
          </form>
        @endif

        @if(InternshipLifecycle::can($p, 'completed'))
          <hr>
          <p class="iis-help mt-0">{{ __('Completion needs a supervisor, closed attendance, an evaluation and an approved final report.') }}</p>
          <form method="post" action="{{ route('assignments.complete', $p) }}" data-confirm="{{ __('Verify completion of this internship and issue the certificate?') }}">
            @csrf<button class="iis-btn w-100" @disabled(! $ready)>{{ __('Verify completion and issue certificate') }}</button>
          </form>
        @endif

        @if(InternshipLifecycle::can($p, 'cancelled'))
          <hr>
          <x-reason-action :action="route($p->isActive() ? 'assignments.cancel' : 'registrations.applications.cancel', $p)" :label="$p->isActive() ? __('Cancel placement') : __('Cancel application')" :size="null"
            :message="__('The student and supervisor are notified. Attendance, reports and other records are kept.')"/>
        @endif
      </x-card>
    @endif

    <x-card :title="__('Related records')">
      <ul class="iis-links">
        @if($p->certificate)<li><a href="{{ route('certificates.print', $p->certificate) }}">{{ __('Certificate') }}</a></li>@endif
        @if($p->isActive() && $me->isStudent() && $me->hasPermission('reports', 'create'))<li><a href="{{ route('submissions.index', ['assignment' => $p]) }}">{{ __('Submit report') }}</a></li>@endif
        @if($p->isActive() && $me->isSupervisor() && $me->hasPermission('evaluations', 'create'))<li><a href="{{ route('evaluations.index', ['assignment' => $p]) }}">{{ __('Evaluate') }}</a></li>@endif
        @if($me->isAdministrator() && $me->hasPermission('reports'))<li><a href="{{ route('reports.index') }}">{{ __('Reports') }}</a></li>@endif
        @if($me->hasPermission('attendance'))<li><a href="{{ route('attendance.index') }}">{{ __('Attendance') }}</a></li>@endif
        @if($me->hasPermission('documents'))<li><a href="{{ route('documents.index', ['assignment' => $p]) }}">{{ __('Documents') }}</a></li>@endif
        @if($me->hasPermission('schedule'))<li><a href="{{ route('calendar.index') }}">{{ __('Internship Schedule') }}</a></li>@endif
      </ul>
    </x-card>
  </div>
</div>
@endsection
