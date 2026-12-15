@extends('layouts.app') @section('title','ការចុះឈ្មោះ') @section('mainclass','pg-regs') @section('content')
@use('App\Support\Khmer')
@php $colors=[['#dbeafe','#2563eb'],['#d1fae5','#15803d'],['#fde7b8','#c2650a']]; @endphp
<div class="mb-2 ms-2 text-end"><a class="btn-line" href="{{ route('registrations.applications') }}">ពាក្យស្នើកម្មសិក្សា (ពី App) →</a></div>
<div class="tabs">
  <a class="{{ $tab==='pending'?'on':'' }}" href="{{ route('registrations.index',['tab'=>'pending']) }}">រង់ចាំអនុម័ត</a>
  <a class="{{ $tab==='approved'?'on':'' }}" href="{{ route('registrations.index',['tab'=>'approved']) }}">បានអនុម័ត</a>
  <a class="{{ $tab==='rejected'?'on':'' }}" href="{{ route('registrations.index',['tab'=>'rejected']) }}">បានបដិសេធ</a>
</div>
@forelse($users as $u)
  @php [$bg,$fg]=$colors[$loop->index%3]; @endphp
  <div class="reg-row">
    <div class="reg-av" style="background:{{ $bg }};color:{{ $fg }}">{{ mb_substr($u->name,0,1) }}</div>
    <div class="reg-info">
      <div class="nm">{{ $u->name }}</div>
      <div class="meta">ចុះឈ្មោះជា: <span class="role-chip {{ $u->role }}">{{ ucfirst($u->role) }}</span></div>
      <div class="meta">{{ $u->email }} · កាលពី {{ Khmer::since($u->created_at) }}</div>
    </div>
    <div class="reg-actions">
      <a class="view" href="{{ route('users.show',$u) }}">មើល<br>លម្អិត</a>
      @if($tab==='pending')
        <form method="post" action="{{ route('registrations.reject',$u) }}">@csrf<button class="rej">បដិសេធ</button></form>
        <form method="post" action="{{ route('registrations.approve',$u) }}">@csrf<button class="ok">អនុម័ត</button></form>
      @elseif($tab==='approved')
        <form method="post" action="{{ route('registrations.reject',$u) }}">@csrf<button class="rej">បដិសេធ</button></form>
      @else
        <form method="post" action="{{ route('registrations.approve',$u) }}">@csrf<button class="ok">អនុម័ត</button></form>
      @endif
    </div>
  </div>
@empty
  <p class="text-muted ms-2">—</p>
@endforelse
@endsection
