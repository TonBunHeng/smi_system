@extends('layouts.app') @section('title',__('Notifications')) @section('mainclass','pg-mod') @section('content')
@use('App\Support\Khmer')
@php $icons=['urgent'=>['clock','urgent'],'registration'=>['user-check','reg'],'report'=>['file','ok'],'company'=>['building','muted'],'info'=>['bell','muted']]; @endphp
<div class="mod-toolbar">
  <a class="chip {{ $filter==='all'?'on':'' }}" href="{{ route('notifications.index') }}">{{ __('All') }}</a>
  <a class="chip {{ $filter==='unread'?'on':'' }}" href="{{ route('notifications.index',['filter'=>'unread']) }}">{{ __('Unread') }} · {{ $unread }}</a>
  <a class="chip {{ $filter==='urgent'?'on':'' }}" href="{{ route('notifications.index',['filter'=>'urgent']) }}">{{ __('Urgent') }} · {{ $urgent }}</a>
  <form class="ms-auto" method="post" action="{{ route('notifications.readAll') }}">@csrf<button class="btn-line"><x-icon name="checks" :size="16"/> {{ __('Mark all read') }}</button></form>
</div>
@forelse($groups as $label=>$items)
  <div class="grp">{{ $label }}</div>
  @foreach($items as $n)
    @php [$ic,$cls]=$icons[$n->type] ?? $icons['info']; @endphp
    <form method="post" action="{{ route('notifications.read',$n) }}">@csrf
      <button class="notif n-{{ $cls }}">
        <x-icon name="{{ $ic }}" :size="24"/>
        <span class="grow"><span class="tt">{{ $n->title }}</span><span class="sub">{{ $n->body ? $n->body.' · ' : '' }}{{ Khmer::since($n->created_at) }}</span></span>
        @unless($n->read_at)<i class="dot"></i>@endunless
      </button>
    </form>
  @endforeach
@empty
  <p class="text-muted">{{ __('No notifications') }}</p>
@endforelse
@endsection
