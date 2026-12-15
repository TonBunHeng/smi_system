@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Status')
@php
  $me = auth()->user();
  $title = $admin ? __('Internship Placements') : ($me->isSupervisor() ? __('Assigned Students') : __('My Internship Placement'));
@endphp
@section('title', $title)
@section('page-head')
<x-page-header :title="$title" :subtitle="trans_choice(':count placement|:count placements', $rows->total(), ['count' => Khmer::digits($rows->total())])">
  @if($form)
    <x-slot:actions>
      <a class="iis-btn iis-btn-secondary" href="{{ route('supervisor-assignments.index') }}">{{ __('Supervisor Assignments') }}</a>
      <button type="button" class="iis-btn" data-dialog="place-dialog"><x-icon name="plus" :size="16"/> {{ __('Place a student') }}</button>
    </x-slot:actions>
  @endif
</x-page-header>
@endsection
@section('content')
  <x-card flush>
    <x-slot:filters>
      @if($admin)
        <x-search-filter :placeholder="__('Student, program or company')">
          <div class="iis-field">
            <label for="filter-status">{{ __('Status') }}</label>
            <select class="iis-select" id="filter-status" name="status">
              <option value="">{{ __('All statuses') }}</option>
              @foreach(\App\Http\Controllers\AssignmentController::FILTERS as $value)<option value="{{ $value }}" @selected($status === $value)>{{ Status::label($value) }}</option>@endforeach
            </select>
          </div>
        </x-search-filter>
      @endif
    </x-slot:filters>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr>
          @unless($me->isStudent())<th scope="col">{{ __('Student') }}</th>@endunless
          <th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Period') }}</th>
          @unless($me->isSupervisor())<th scope="col">{{ __('Supervisor') }}</th>@endunless
          <th scope="col">{{ __('Final report') }}</th><th scope="col" class="num">{{ __('Grade') }}</th><th scope="col">{{ __('Status') }}</th>
          <th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
        </tr></thead>
        <tbody>
        @forelse($rows as $p)
          <tr>
            @unless($me->isStudent())<td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $p) }}">{{ $p->intern->name }}</a><span class="sub">{{ $p->intern->student_id ?: $p->intern->email }}</span></td>@endunless
            <td data-label="{{ __('Program') }}">@if($me->isStudent())<a href="{{ route('placements.show', $p) }}">{{ $p->program->title }}</a>@else{{ $p->program->title }}@endif<span class="sub">{{ $p->program->company->name }}</span></td>
            <td data-label="{{ __('Period') }}">{{ Khmer::range($p->program->start_date, $p->program->end_date) }}</td>
            @unless($me->isSupervisor())<td data-label="{{ __('Supervisor') }}">{{ $p->supervisor?->name ?? __('Not assigned') }}</td>@endunless
            <td data-label="{{ __('Final report') }}">{{ $p->final_approved ? __('Approved') : __('Not yet approved') }}</td>
            <td data-label="{{ __('Grade') }}" class="num">{{ $p->evaluation ? Khmer::digits($p->evaluation->grade) : '—' }}</td>
            <td data-label="{{ __('Status') }}"><x-status :value="$p->status"/></td>
            <td class="actions">
              @if($p->certificate)
                <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('certificates.print', $p->certificate) }}">{{ __('Certificate') }}</a>
              @endif
              <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('placements.show', $p) }}">{{ __('Details') }}<span class="visually-hidden"> {{ $p->intern->name }}</span></a>
            </td>
          </tr>
        @empty
          <tr><td colspan="8"><x-empty :title="__('No placements yet')" :message="$admin ? __('Approved applications and direct placements appear here.') : null"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($rows->hasPages())
      <x-slot:footer>
        <span>{{ __('Showing :from–:to of :total', ['from' => $rows->firstItem(), 'to' => $rows->lastItem(), 'total' => $rows->total()]) }}</span>
        {{ $rows->links('pagination::bootstrap-5') }}
      </x-slot:footer>
    @endif
  </x-card>

  @if($form)
  <dialog class="iis-dialog iis-dialog-wide" id="place-dialog" aria-labelledby="place-title" @if($errors->hasAny(['intern_id', 'program_id', 'supervisor_id', 'cohort_id'])) data-open @endif>
  <form method="post" action="{{ route('assignments.store') }}">
    @csrf
    <h2 id="place-title">{{ __('Place a student') }}</h2>
    <div class="iis-dialog-body">
      <p class="iis-help">{{ __('Places the student in the program and assigns the supervisor. An existing application for the same program is approved.') }}</p>
      <x-field :label="__('Student')" for="intern_id" name="intern_id" required>
        <select class="iis-select" id="intern_id" name="intern_id" required>
          <option value="">{{ __('Select student') }}</option>
          @foreach($students as $student)<option value="{{ $student->id }}" @selected(old('intern_id', request('student')) == $student->id)>{{ $student->name }}{{ $student->student_id ? ' · '.$student->student_id : '' }}</option>@endforeach
        </select>
      </x-field>
      <x-field :label="__('Program')" for="program_id" name="program_id" required>
        <select class="iis-select" id="program_id" name="program_id" required>
          <option value="">{{ __('Select program') }}</option>
          @foreach($programs as $program)<option value="{{ $program->id }}" @selected(old('program_id', request('program')) == $program->id)>{{ $program->title }} · {{ $program->company->name }}</option>@endforeach
        </select>
      </x-field>
      <x-field :label="__('Supervisor')" for="supervisor_id" name="supervisor_id" required>
        <select class="iis-select" id="supervisor_id" name="supervisor_id" required>
          <option value="">{{ __('Select supervisor') }}</option>
          @foreach($supervisors as $person)<option value="{{ $person->id }}" @selected(old('supervisor_id', request('supervisor')) == $person->id)>{{ $person->name }}</option>@endforeach
        </select>
      </x-field>
      <x-field :label="__('Cohort')" for="cohort_id" name="cohort_id">
        <select class="iis-select" id="cohort_id" name="cohort_id">
          <option value="">{{ __('Not set') }}</option>
          @foreach($cohorts as $group)<option value="{{ $group->id }}" @selected(old('cohort_id', request('cohort')) == $group->id)>{{ $group->label }}</option>@endforeach
        </select>
      </x-field>
    </div>
    <div class="iis-form-actions">
      <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
      <button class="iis-btn" type="submit">{{ __('Save placement') }}</button>
    </div>
  </form>
  </dialog>
  @endif
@endsection
