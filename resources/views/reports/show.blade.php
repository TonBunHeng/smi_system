@extends('layouts.app')
@use('App\Support\Khmer')
@php
  $me = auth()->user();
  $p = $report->registration;
  $canReview = $report->status === 'pending' && $p && $p->isActive()
      && (($me->isSupervisor() && $p->supervisor_id === $me->id) || $me->isAdministrator()) && $me->hasPermission('reports', 'edit');
  $canRevise = $me->isStudent() && $report->intern_id === $me->id && $report->status === 'rejected' && $p?->isActive() && $me->hasPermission('reports', 'edit');
  $labels = ['approved' => __('Approved'), 'rejected' => __('Rejected'), 'comment' => __('Comment'), 'resubmitted' => __('Revised and resubmitted')];
@endphp
@section('title', $report->heading)
@section('page-head')
<x-page-header :title="$report->heading" :subtitle="$report->intern?->name.($p ? ' · '.$p->program->title.' · '.$p->program->company->name : '')">
  <x-slot:actions><x-status :value="$report->status"/></x-slot:actions>
</x-page-header>
@endsection
@section('content')
<div class="iis-grid iis-grid-aside">
  <div>
    <x-card :title="$report->title">
      <dl class="iis-dl mb-3">
        <dt>{{ __('Submitted') }}</dt><dd>{{ Khmer::datetime($report->submitted_at) }}</dd>
        @if($report->period_start)<dt>{{ __('Period') }}</dt><dd>{{ Khmer::date($report->period_start) }} – {{ Khmer::date($report->period_end) }}</dd>@endif
        @if($p)<dt>{{ __('Supervisor') }}</dt><dd>{{ $p->supervisor?->name ?? __('Not assigned') }}</dd>@endif
      </dl>
      <div class="pre-line">{{ $report->notes ?: '—' }}</div>
      @if($report->file)<p class="mt-3"><a class="iis-btn iis-btn-secondary" href="{{ asset('storage/'.$report->file) }}" target="_blank" rel="noopener">{{ __('Download file') }}</a></p>@endif
    </x-card>

    @if($canRevise)
    <form method="post" action="{{ route('reports.resubmit', $report) }}">
      @csrf
      <x-card :title="__('Revise and resubmit')">
        <x-field :label="__('Report')" for="revise-notes" name="notes" required :help="__('Address the feedback, then send the report for review again.')">
          <textarea class="iis-textarea" id="revise-notes" name="notes" rows="8" maxlength="5000" required>{{ old('notes', $report->notes) }}</textarea>
        </x-field>
        <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Resubmit report') }}</button></div>
      </x-card>
    </form>
    @endif
  </div>

  <div>
    @if($canReview)
    <form method="post" action="{{ $me->isSupervisor() ? route('submissions.review', $report) : route('reports.approve', $report) }}">
      @csrf
      <x-card :title="__('Review')">
        @if($me->isSupervisor())
          <x-field :label="__('Feedback')" for="feedback" name="feedback" :help="__('The student sees this feedback. Explain what to change when you reject.')">
            <textarea class="iis-textarea" id="feedback" name="feedback" rows="4" maxlength="2000">{{ old('feedback') }}</textarea>
          </x-field>
          <div class="iis-form-actions">
            <button class="iis-btn iis-btn-danger" name="status" value="rejected" type="submit">{{ __('Reject') }}</button>
            <button class="iis-btn" name="status" value="approved" type="submit">{{ __('Approve') }}</button>
          </div>
        @else
          <div class="iis-actions">
            <button class="iis-btn" type="submit">{{ __('Approve') }}</button>
            <x-reason-action :action="route('reports.reject', $report)" :label="__('Reject')" :size="null" :required="false" :title="__('Reject report')" :message="__('The student sees this feedback and can revise the report.')"/>
          </div>
        @endif
      </x-card>
    </form>
    @endif

    <x-card :title="__('Feedback')">
      <ol class="iis-steps">
        @forelse($report->thread as $entry)
          <li class="done">
            <strong>{{ $labels[$entry->decision] ?? $entry->decision }}</strong>
            <span class="sub">{{ $entry->author?->name ?? '—' }} · {{ Khmer::datetime($entry->created_at) }}</span>
            @if($entry->comment)<div class="pre-line mt-1">{{ $entry->comment }}</div>@endif
          </li>
        @empty
          <li>{{ __('No feedback yet.') }}</li>
        @endforelse
      </ol>
      @if($report->status !== 'draft')
      <form method="post" action="{{ route('reports.comment', $report) }}" class="mt-3">
        @csrf
        <x-field :label="__('Add a comment')" for="comment" name="comment" required>
          <textarea class="iis-textarea" id="comment" name="comment" rows="3" maxlength="2000" required></textarea>
        </x-field>
        <div class="iis-form-actions"><button class="iis-btn iis-btn-secondary" type="submit">{{ __('Send comment') }}</button></div>
      </form>
      @endif
    </x-card>
  </div>
</div>
@endsection
