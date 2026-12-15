@extends('layouts.app') @section('title',__('User details')) @section('mainclass','pg-show') @section('content')
@use('App\Support\Khmer')
<a class="back-btn" href="{{ route('users.index') }}"><x-icon name="arrow-left" :size="20"/> {{ __('Back') }}</a>
<div class="grey-card show-card">
  <div class="show-head">
    <img class="avatar user" src="{{ $user->avatar_url }}" alt="">
    <div>
      <h3>{{ $user->name }}</h3>
      <div class="sub"><span>{{ ucfirst($user->role) }}</span><span class="pill pill-{{ $user->status }}">{{ $user->status==='pending' ? __('Pending') : Khmer::status($user->status) }}</span></div>
    </div>
    @if($access['edit'])
    <div class="show-actions">
      <a class="btn-outline-blue" href="{{ route('users.index',['edit'=>$user->id]) }}"><x-icon name="edit" :size="18"/> {{ __('Edit') }}</a>
      @unless($user->is(auth()->user()))
      <form method="post" action="{{ route('users.suspend',$user) }}">@csrf<button class="btn-outline-red"><x-icon name="lock" :size="18"/> {{ $user->status==='inactive' ? __('Reactivate user') : __('Suspend account') }}</button></form>
      @endunless
    </div>
    @endif
  </div>
  <div class="info-grid">
    <div><span class="lbl">{{ __('Email') }}</span><span class="val">{{ $user->email }}</span></div>
    <div><span class="lbl">{{ __('Phone') }}</span><span class="val">{{ $user->phone ?: '—' }}</span></div>
    <div><span class="lbl">{{ __('Joined') }}</span><span class="val">{{ Khmer::date($user->created_at) }}</span></div>
  </div>
</div>
<div class="stat3">
  <div class="box"><span>Intern {{ __('Supervised') }}</span><strong>{{ $user->role==='supervisor' && $managed ? $managed : '-' }}</strong></div>
  <div class="box"><span>{{ __('Total activities') }}</span><strong>{{ $activity }}</strong></div>
  <div class="box"><span>{{ __('Workdays') }}</span><strong>{{ $workDays }}</strong></div>
</div>
<div class="grey-card list-card">
  <h4>{{ __('Recent activity') }}</h4>
  @if($recent)
  <div class="act-row"><x-icon name="plus-circle" :size="24"/><span>{{ __('Created account') }} {{ ucfirst($recent->role) }} {{ __('New') }}</span><span class="when">{{ $recent->created_at->isToday() ? __('Today') : Khmer::since($recent->created_at) }}</span></div>
  @endif
  @if($approved)
  <div class="act-row"><x-icon name="user-check" :size="24"/><span>{{ __('Approved requests') }} <span class="red">{{ Khmer::digits($approved) }}</span> {{ __('people') }}</span><span class="when">{{ Khmer::since(now()->subDays(2)) }}</span></div>
  @endif
</div>
@endsection
