@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Status')
@use('App\Models\Announcement')
@section('title', __('Announcements'))
@section('page-head')
<x-page-header :title="__('Announcements')" :subtitle="__('Notices for students, supervisors or administrators. Each audience is notified once, when the announcement is published.')">
  @if($access['create'])
    <x-slot:actions>
      <button type="button" class="iis-btn" data-dialog="announce-dialog"><x-icon name="plus" :size="16"/> {{ __('New announcement') }}</button>
    </x-slot:actions>
  @endif
</x-page-header>
@endsection
@section('content')
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Title or message')">
      <div class="iis-field">
        <label for="filter-audience">{{ __('Audience') }}</label>
        <select class="iis-select" id="filter-audience" name="audience">
          <option value="">{{ __('All audiences') }}</option>
          @foreach(Announcement::AUDIENCES as $key => $label)<option value="{{ $key }}" @selected(request('audience') === $key)>{{ __($label) }}</option>@endforeach
        </select>
      </div>
      <div class="iis-field">
        <label for="filter-state">{{ __('Status') }}</label>
        <select class="iis-select" id="filter-state" name="state">
          <option value="">{{ __('All statuses') }}</option>
          @foreach(['published', 'scheduled', 'draft'] as $value)<option value="{{ $value }}" @selected(request('state') === $value)>{{ Status::label($value) }}</option>@endforeach
        </select>
      </div>
    </x-search-filter>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Announcement') }}</th><th scope="col">{{ __('Audience') }}</th><th scope="col">{{ __('Publication') }}</th>
        <th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr></thead>
      <tbody>
      @forelse($items as $item)
        <tr>
          <td data-label="{{ __('Announcement') }}">{{ $item->title }}<span class="sub">{{ Str::limit($item->body, 120) }}</span></td>
          <td data-label="{{ __('Audience') }}">{{ __(Announcement::AUDIENCES[$item->audience] ?? $item->audience) }}</td>
          <td data-label="{{ __('Publication') }}">{{ $item->published_at ? Khmer::datetime($item->published_at) : '—' }}<span class="sub">{{ $item->author?->name }}</span></td>
          <td data-label="{{ __('Status') }}"><x-status :value="$item->state()"/></td>
          <td class="actions">
            @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('announcements.edit', $item) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $item->title }}</span></a>@endif
            @if($access['delete'])
              <form method="post" action="{{ route('announcements.destroy', $item) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $item->title]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}<span class="visually-hidden"> {{ $item->title }}</span></button></form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5"><x-empty :title="__('No announcements')" :message="$access['create'] ? __('Write the first announcement.') : null"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($items->hasPages())
    <x-slot:footer>
      <span>{{ __('Showing :from–:to of :total', ['from' => $items->firstItem(), 'to' => $items->lastItem(), 'total' => $items->total()]) }}</span>
      {{ $items->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>

@if($access['create'])
<dialog class="iis-dialog iis-dialog-wide" id="announce-dialog" aria-labelledby="announce-title" @if($errors->hasAny(['title', 'body', 'audience', 'publish', 'published_at'])) data-open @endif>
<form method="post" action="{{ route('announcements.store') }}">
  @csrf
  <h2 id="announce-title">{{ __('New announcement') }}</h2>
  <div class="iis-dialog-body">@include('announcements.form')</div>
  <div class="iis-form-actions">
    <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
    <button class="iis-btn" type="submit">{{ __('Save') }}</button>
  </div>
</form>
</dialog>
@endif
@endsection
