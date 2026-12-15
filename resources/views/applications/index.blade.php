@extends('layouts.app') @section('title','ពាក្យស្នើកម្មសិក្សា') @section('mainclass','pg-regs') @section('content')
@use('App\Support\Khmer')
<div class="mb-2 ms-2"><a class="back-btn" style="margin-bottom:18px" href="{{ route('registrations.index') }}"><x-icon name="arrow-left" :size="18"/> ការចុះឈ្មោះគណនី</a></div>
<div class="tabs">
  <a class="{{ $tab==='pending'?'on':'' }}" href="{{ route('registrations.applications',['tab'=>'pending']) }}">រង់ចាំអនុម័ត</a>
  <a class="{{ $tab==='approved'?'on':'' }}" href="{{ route('registrations.applications',['tab'=>'approved']) }}">បានអនុម័ត</a>
  <a class="{{ $tab==='rejected'?'on':'' }}" href="{{ route('registrations.applications',['tab'=>'rejected']) }}">បានបដិសេធ</a>
</div>
@forelse($rows as $r)
  <div class="reg-row">
    <div class="reg-av" style="background:#dbeafe;color:#2563eb">{{ mb_substr($r->intern?->name ?? '?',0,1) }}</div>
    <div class="reg-info">
      <div class="nm">{{ $r->intern?->name }}</div>
      <div class="meta">ដាក់ពាក្យ: <b>{{ $r->program?->title }}</b> · {{ $r->program?->company?->name }}</div>
      <div class="meta">{{ $r->intern?->email }} · កាលពី {{ Khmer::since($r->created_at) }}</div>
    </div>
    <div class="reg-actions">
      @if($tab!=='rejected')<form method="post" action="{{ route('registrations.applications.reject',$r) }}">@csrf<button class="rej">បដិសេធ</button></form>@endif
      @if($tab!=='approved')<form method="post" action="{{ route('registrations.applications.approve',$r) }}">@csrf<button class="ok">អនុម័ត</button></form>@endif
    </div>
  </div>
@empty
  <p class="text-muted ms-2">—</p>
@endforelse
@endsection
