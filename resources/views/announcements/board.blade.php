@extends('layouts.app')
@use('App\Support\Khmer')
@section('title', __('Announcements'))
@section('page-head')
<x-page-header :title="__('Announcements')" :subtitle="__('Notices from the internship office.')"/>
@endsection
@section('content')
@forelse($items as $item)
  <article class="iis-card iis-notice" aria-labelledby="notice-{{ $item->id }}">
    <header class="iis-card-head">
      <h2 id="notice-{{ $item->id }}">{{ $item->title }}</h2>
      <time datetime="{{ $item->published_at->toIso8601String() }}">{{ Khmer::datetime($item->published_at) }}</time>
    </header>
    <div class="iis-card-body">
      <div class="iis-notice-body">{!! nl2br(e($item->body)) !!}</div>
      @if($item->author)<p class="iis-help mb-0">{{ $item->author->name }}</p>@endif
    </div>
  </article>
@empty
  <x-card><x-empty :title="__('No announcements')" :message="__('Notices from the internship office will appear here.')"/></x-card>
@endforelse
{{ $items->links('pagination::bootstrap-5') }}
@endsection
