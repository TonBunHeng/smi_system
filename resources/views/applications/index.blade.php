@extends('layouts.app') @section('title',__('Internship applications')) @section('mainclass','pg-regs') @section('content')
@use('App\Support\Khmer')
<div class="mb-2 ms-2"><a class="back-btn" style="margin-bottom:18px" href="{{ route('registrations.index') }}"><x-icon name="arrow-left" :size="18"/> {{ __('Account registrations') }}</a></div>
<div class="tabs">
  <a class="{{ $tab==='pending'?'on':'' }}" href="{{ route('registrations.applications',['tab'=>'pending']) }}">{{ __('Awaiting approval') }}</a>
  <a class="{{ $tab==='approved'?'on':'' }}" href="{{ route('registrations.applications',['tab'=>'approved']) }}">{{ __('Approved') }}</a>
  <a class="{{ $tab==='rejected'?'on':'' }}" href="{{ route('registrations.applications',['tab'=>'rejected']) }}">{{ __('Rejected') }}</a>
</div>
@forelse($rows as $r)
  <div class="reg-row">
    <div class="reg-av" style="background:#dbeafe;color:#2563eb">{{ mb_substr($r->intern?->name ?? '?',0,1) }}</div>
    <div class="reg-info">
      <div class="nm">{{ $r->intern?->name }}</div>
      <div class="meta">{{ __('Applications') }}: <b><a href="{{ route('registrations.show',$r) }}">{{ $r->program?->title }}</a></b> · {{ $r->program?->company?->name }}</div>
      <div class="meta">{{ $r->intern?->email }} · {{ __('Since') }} {{ Khmer::since($r->created_at) }}</div>
    </div>
    @if($access['edit'])
    <div class="reg-actions">
      @if($tab==='approved')<a class="view" href="{{ route('assignments.index',['student'=>$r->intern_id,'program'=>$r->program_id,'supervisor'=>$r->supervisor_id,'cohort'=>$r->cohort_id]) }}">{{ __('Assign') }}</a>@endif
      @if($tab!=='rejected' && !$r->supervisor_id)<form method="post" action="{{ route('registrations.applications.reject',$r) }}">@csrf<button class="rej">{{ __('Reject') }}</button></form>@endif
      @if($tab!=='approved')<form method="post" action="{{ route('registrations.applications.approve',$r) }}">@csrf<button class="ok">{{ __('Approve') }}</button></form>@endif
    </div>
    @endif
  </div>
@empty
  <div class="empty-state"><x-icon name="file" :size="32"/><p>{{ __('No requests in this list') }}</p></div>
@endforelse
@endsection
