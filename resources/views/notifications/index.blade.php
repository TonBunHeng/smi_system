@extends('layouts.app')
@use('App\Support\Khmer')
@section('title', __('Notifications'))
@section('page-head')
<x-page-header :title="__('Notifications')" :subtitle="trans_choice(':count unread notification|:count unread notifications', $counts['unread'], ['count' => Khmer::digits($counts['unread'])])">
  @if($counts['unread'])
    <x-slot:actions>
      <form method="post" action="{{ route($routes['all']) }}">@csrf<button class="iis-btn iis-btn-secondary"><x-icon name="checks" :size="16"/> {{ __('Mark all read') }}</button></form>
    </x-slot:actions>
  @endif
</x-page-header>
@endsection
@section('content')
@php
  $icons = ['urgent' => 'clock', 'registration' => 'user-check', 'report' => 'file', 'company' => 'building', 'announcement' => 'megaphone'];
  $tabs = ['all' => [__('All'), null], 'unread' => [__('Unread'), $counts['unread']], 'urgent' => [__('Urgent'), $counts['urgent']]];
@endphp
<nav aria-label="{{ __('Filter notifications') }}">
  <ul class="iis-tabs">
    @foreach($tabs as $value => [$label, $count])
      <li><a href="{{ route($routes['index'], $value === 'all' ? [] : ['filter' => $value]) }}" @if($filter === $value) aria-current="page" @endif>{{ $label }}@if($count !== null)<span class="count">{{ Khmer::digits($count) }}</span>@endif</a></li>
    @endforeach
  </ul>
</nav>
<x-card flush>
  @if($items->isEmpty())
    <x-empty :title="__('No notifications')" :message="$filter === 'unread' ? __('You are up to date.') : null"/>
  @else
    <ul class="iis-feed">
      @foreach($items as $item)
        @php($read = $item->isRead())
        <li @class(['unread' => ! $read, 'urgent' => $item->type === 'urgent'])>
          <span class="iis-feed-icon" aria-hidden="true"><x-icon :name="$icons[$item->type] ?? 'bell'" :size="18"/></span>
          <div class="iis-feed-text">
            <strong>@unless($read)<span class="visually-hidden">{{ __('Unread') }}: </span>@endunless{{ $item->title }}</strong>
            @if($item->body)<span>{{ $item->body }}</span>@endif
            <time datetime="{{ $item->created_at->toIso8601String() }}" title="{{ Khmer::datetime($item->created_at) }}">{{ Khmer::since($item->created_at) }}</time>
          </div>
          @unless($read)
            <form method="post" action="{{ route($routes['read'], $item) }}">@csrf<button class="iis-btn iis-btn-link iis-btn-sm">{{ __('Mark as read') }}<span class="visually-hidden">: {{ $item->title }}</span></button></form>
          @endunless
        </li>
      @endforeach
    </ul>
  @endif
  @if($items->hasPages())
    <x-slot:footer>
      <span>{{ __('Showing :from–:to of :total', ['from' => $items->firstItem(), 'to' => $items->lastItem(), 'total' => $items->total()]) }}</span>
      {{ $items->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>
@endsection
