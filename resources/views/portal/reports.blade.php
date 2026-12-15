@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Status')
@php
  $me = auth()->user();
  $title = $me->isSupervisor() ? __('Report Review') : (['weekly' => __('Weekly Reports'), 'final' => __('Final Report')][$type] ?? __('Reports'));
  $active = $placements->filter->isActive();
@endphp
@section('title', $title)
@section('page-head')
<x-page-header :title="$title" :subtitle="$me->isSupervisor() ? __('Reports from your students. Reports waiting for review are listed first.') : __('Submit your reports and follow the supervisor feedback.')"/>
@endsection
@section('content')
<div class="{{ $me->isStudent() && $active->isNotEmpty() && ($access['create'] ?? false) ? 'iis-grid iis-grid-aside' : '' }}">
  <x-card flush>
    <x-slot:filters>
      <form method="get" action="{{ route('submissions.index') }}" class="iis-filter">
        @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        <div class="iis-field">
          <label for="filter-status">{{ __('Status') }}</label>
          <select class="iis-select" id="filter-status" name="status">
            <option value="">{{ __('All statuses') }}</option>
            @foreach($me->isStudent() ? ['draft', 'pending', 'approved', 'rejected'] : ['pending', 'approved', 'rejected'] as $value)<option value="{{ $value }}" @selected($status === $value)>{{ Status::label($value) }}</option>@endforeach
          </select>
        </div>
        <button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button>
      </form>
    </x-slot:filters>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr>
          @unless($me->isStudent())<th scope="col">{{ __('Student') }}</th>@endunless
          <th scope="col">{{ __('Report') }}</th><th scope="col">{{ __('Submitted') }}</th><th scope="col">{{ __('Status') }}</th>
          <th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
        </tr></thead>
        <tbody>
        @forelse($reports as $report)
          <tr>
            @unless($me->isStudent())<td data-label="{{ __('Student') }}">{{ $report->intern?->name }}<span class="sub">{{ $report->registration?->program?->title }}</span></td>@endunless
            <td data-label="{{ __('Report') }}">
              <a href="{{ route('reports.show', ['report' => $report, 'type' => $type]) }}">{{ $report->heading }}</a>
              <span class="sub">{{ \Illuminate\Support\Str::limit($report->notes, 110) }}</span>
            </td>
            <td data-label="{{ __('Submitted') }}">{{ Khmer::date($report->submitted_at) }}</td>
            <td data-label="{{ __('Status') }}"><x-status :value="$report->status"/>@if($report->thread_count)<span class="sub">{{ trans_choice(':count comment|:count comments', $report->thread_count, ['count' => Khmer::digits($report->thread_count)]) }}</span>@endif</td>
            <td class="actions">
              <a class="iis-btn {{ $me->isSupervisor() && $report->status === 'pending' ? '' : 'iis-btn-secondary' }} iis-btn-sm" href="{{ route('reports.show', ['report' => $report, 'type' => $type]) }}">
                {{ $me->isSupervisor() && $report->status === 'pending' ? __('Review') : __('View') }}<span class="visually-hidden"> {{ $report->heading }}</span>
              </a>
            </td>
          </tr>
        @empty
          <tr><td colspan="5"><x-empty :title="__('No reports yet')"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($reports->hasPages())
      <x-slot:footer>
        <span>{{ __('Showing :from–:to of :total', ['from' => $reports->firstItem(), 'to' => $reports->lastItem(), 'total' => $reports->total()]) }}</span>
        {{ $reports->links('pagination::bootstrap-5') }}
      </x-slot:footer>
    @endif
  </x-card>

  @if($me->isStudent() && $active->isNotEmpty() && ($access['create'] ?? false))
  <form method="post" action="{{ route('submissions.store') }}">
    @csrf
    <x-card :title="__('Submit a report')">
      <x-field :label="__('Placement')" for="registration_id" name="registration_id" required>
        <select class="iis-select" id="registration_id" name="registration_id" required>
          @if($active->count() > 1)<option value="">{{ __('Select') }}</option>@endif
          @foreach($active as $p)<option value="{{ $p->id }}" @selected(old('registration_id', request('assignment')) == $p->id)>{{ $p->program->title }} · {{ $p->program->company->name }}</option>@endforeach
        </select>
      </x-field>
      <x-field :label="__('Report type')" for="type" name="type" required>
        <select class="iis-select" id="type" name="type" required>
          <option value="weekly" @selected(old('type', $type) !== 'final')>{{ __('Weekly report') }}</option>
          <option value="final" @selected(old('type', $type) === 'final')>{{ __('Final report') }}</option>
        </select>
      </x-field>
      <x-field :label="__('Report')" for="notes" name="notes" required :help="__('What you did, what you learned and what you plan next.')">
        <textarea class="iis-textarea" id="notes" name="notes" rows="8" maxlength="5000" required>{{ old('notes') }}</textarea>
      </x-field>
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Submit report') }}</button></div>
    </x-card>
  </form>
  @endif
</div>
@endsection
