@extends('layouts.app')
@section('title',__('Notifications'))
@section('content')
<form action="{{ route('inbox.read') }}" method="post" class="mb-3">@csrf<button class="btn-line">{{ __('Mark all read') }}</button></form>
@forelse($items as $item)
<div class="notif"><x-icon name="bell"/><div class="grow"><strong>{{ $item->title }}</strong><p class="muted">{{ $item->body }} · {{ $item->created_at->timezone(config('iis.timezone'))->format('d/m/Y H:i') }}</p></div>@unless($item->read_at)<span class="dot"></span>@endunless</div>
@empty <div class="empty-state">{{ __('No data.') }}</div> @endforelse
{{ $items->links('pagination::bootstrap-5') }}
@endsection
