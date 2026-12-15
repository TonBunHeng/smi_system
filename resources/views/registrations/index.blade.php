@extends('layouts.app') @section('title',__('Registrations')) @section('mainclass','pg-regs') @section('content')
@use('App\Support\Khmer')
@php $colors=[['#dbeafe','#2563eb'],['#d1fae5','#15803d'],['#fde7b8','#c2650a']]; @endphp
<div class="mb-2 ms-2 text-end"><a class="btn-line" href="{{ route('registrations.applications') }}">{{ __('Student applications') }} →</a></div>
<div class="tabs">
  <a class="{{ $tab==='pending'?'on':'' }}" href="{{ route('registrations.index',['tab'=>'pending']) }}">{{ __('Awaiting approval') }}</a>
  <a class="{{ $tab==='approved'?'on':'' }}" href="{{ route('registrations.index',['tab'=>'approved']) }}">{{ __('Approved') }}</a>
  <a class="{{ $tab==='rejected'?'on':'' }}" href="{{ route('registrations.index',['tab'=>'rejected']) }}">{{ __('Rejected') }}</a>
</div>
@forelse($users as $u)
  @php [$bg,$fg]=$colors[$loop->index%3]; @endphp
  <div class="reg-row">
    <div class="reg-av" style="background:{{ $bg }};color:{{ $fg }}">{{ mb_substr($u->name,0,1) }}</div>
    <div class="reg-info">
      <div class="nm">{{ $u->name }}</div>
      <div class="meta">{{ __('Registered as') }}: <span class="role-chip {{ $u->role }}">{{ ucfirst($u->role) }}</span></div>
      <div class="meta">{{ $u->email }} · {{ __('Since') }} {{ Khmer::since($u->created_at) }}</div>
    </div>
    <div class="reg-actions">
      @if($permissions['users']['view'])
        <a class="view" href="{{ route('users.show',$u) }}">{{ __('Details') }}</a>
      @endif
      @if($access['edit'] && $tab !== 'rejected')
        <form method="post" action="{{ route('registrations.reject',$u) }}">@csrf<button class="rej">{{ __('Reject') }}</button></form>
      @endif
      @if($access['edit'] && $tab !== 'approved')
        <form method="post" action="{{ route('registrations.approve',$u) }}">@csrf<button class="ok">{{ __('Approve') }}</button></form>
      @endif
    </div>
  </div>
@empty
  <div class="empty-state"><x-icon name="file" :size="32"/><p>{{ __('No requests in this list') }}</p></div>
@endforelse
@endsection
