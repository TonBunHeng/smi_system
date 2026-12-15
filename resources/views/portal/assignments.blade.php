@extends('layouts.app')
@section('title',__('Assignments'))
@section('content')
@if(!$admin)
<div class="portal-welcome">
  <div><h2>{{ auth()->user()->name }}</h2><p>{{ __(ucfirst(auth()->user()->role)) }} · {{ $rows->total() }} {{ $rows->total()===1?__('Assignment'):__('Assignments') }}</p></div>
  <a class="btn-line" href="{{ route('calendar.index') }}"><x-icon name="calendar-check"/> {{ __('Calendar') }}</a>
</div>
@endif
@if($admin && $access['edit'])
<details class="box record" open>
  <summary>{{ __('Assign a student') }}</summary>
  <form class="entry" method="post" action="{{ route('assignments.store') }}">
    @csrf
    <label>{{ __('Student') }}<select name="intern_id" required><option value="">{{ __('Select') }}</option>
      @foreach($students as $student)<option value="{{ $student->id }}" @selected(old('intern_id',request('student'))==$student->id)>{{ $student->name }} · {{ $student->email }}</option>@endforeach
    </select></label>
    <label>{{ __('Program') }}<select name="program_id" required><option value="">{{ __('Select') }}</option>
      @foreach($programs as $program)<option value="{{ $program->id }}" @selected(old('program_id',request('program'))==$program->id)>{{ $program->title }} · {{ $program->company->name }}</option>@endforeach
    </select></label>
    <label>{{ __('Supervisor') }}<select name="supervisor_id" required><option value="">{{ __('Select') }}</option>
      @foreach($supervisors as $person)<option value="{{ $person->id }}" @selected(old('supervisor_id',request('supervisor'))==$person->id)>{{ $person->name }} · {{ $person->email }}</option>@endforeach
    </select></label>
    <label>{{ __('Academic cohorts') }}<select name="cohort_id"><option value="">—</option>
      @foreach($cohorts as $group)<option value="{{ $group->id }}" @selected(old('cohort_id',request('cohort'))==$group->id)>{{ $group->label }}</option>@endforeach
    </select></label>
    <button class="btn-blue">{{ __('Save assignment') }}</button>
  </form>
</details>
@endif
<div class="record-grid">
@forelse($rows as $p)
<section class="box record">
  <div class="record-head"><h2>{{ $p->intern->name }}</h2><span class="pill pill-active">{{ __($p->status) }}</span></div>
  <p>{{ $p->program->title }} · {{ $p->program->company->name }}</p>
  <p class="muted">{{ __('Supervisor') }} · {{ $p->supervisor?->name ?? '—' }} · {{ $p->cohort?->label ?? '—' }}</p>
  <p class="muted">{{ __('Evaluation') }} · {{ $p->evaluation?->grade ?? '—' }} / 100 &nbsp; {{ __('Final report') }} · {{ $p->final_approved ? __('approved') : __('pending') }}</p>
  <div class="record-actions">
    @if($p->certificate)
      <a class="btn-line" href="{{ route('certificates.print',$p->certificate) }}">{{ __('Certificate') }}</a>
    @elseif($p->status==='approved')
      @if($admin && $access['edit'])
        <a href="{{ route('assignments.index',['student'=>$p->intern_id,'program'=>$p->program_id,'supervisor'=>$p->supervisor_id,'cohort'=>$p->cohort_id]) }}" class="btn-line">{{ __('Edit assignment') }}</a>
        @if($p->evaluation && $p->final_approved && $p->supervisor_id)
          <form method="post" action="{{ route('assignments.complete',$p) }}" data-confirm="{{ __('Complete this internship?') }}">@csrf<button class="btn-blue">{{ __('Complete and issue certificate') }}</button></form>
        @endif
      @endif
      @if(auth()->user()->role!=='intern')
        <a class="btn-line" href="{{ route('evaluations.index',['assignment'=>$p]) }}">{{ __('Evaluate') }}</a>
      @else
        <a class="btn-line" href="{{ route('submissions.index',['assignment'=>$p]) }}">{{ __('Submit report') }}</a>
      @endif
      <a class="btn-line" href="{{ route('documents.index',['assignment'=>$p]) }}">{{ __('Documents') }}</a>
      <a class="btn-line" href="{{ route('attendance.index') }}">{{ __('Attendance') }}</a>
    @endif
  </div>
</section>
@empty
<div class="empty-state">{{ __('No assignments yet.') }}</div>
@endforelse
</div>
{{ $rows->links('pagination::bootstrap-5') }}
@endsection
