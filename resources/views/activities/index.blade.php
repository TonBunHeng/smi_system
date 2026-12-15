@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Export')
@use('App\Http\Controllers\ActivityController')
@section('title', __('Activity Logs'))
@section('page-head')
<x-page-header :title="__('Activity Logs')" :subtitle="__('Who created, changed or deleted records, with the values before and after and the address used.')">
  <x-slot:actions>
    @foreach(Export::FORMATS as $format => $label)
      <a class="iis-btn iis-btn-secondary" href="{{ route('activities.index', ['format' => $format] + request()->except(['page', 'format'])) }}" @if($format === 'pdf') target="_blank" rel="noopener" @endif><x-icon name="download" :size="14"/> {{ $label }}</a>
    @endforeach
  </x-slot:actions>
</x-page-header>
@endsection
@section('content')
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Person, record number or IP address')">
      <div class="iis-field"><label for="f-action">{{ __('Action') }}</label>
        <select class="iis-select" id="f-action" name="action"><option value="">{{ __('All actions') }}</option>@foreach($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ ActivityController::describe($a) }}</option>@endforeach</select></div>
      <div class="iis-field"><label for="f-subject">{{ __('Record') }}</label>
        <select class="iis-select" id="f-subject" name="subject"><option value="">{{ __('All records') }}</option>@foreach($subjects as $s)<option value="{{ $s }}" @selected(request('subject') === $s)>{{ __($s) }}</option>@endforeach</select></div>
      <div class="iis-field"><label for="f-from">{{ __('From') }}</label><input class="iis-input" type="date" id="f-from" name="from" value="{{ request('from') }}"></div>
      <div class="iis-field"><label for="f-to">{{ __('To') }}</label><input class="iis-input" type="date" id="f-to" name="to" value="{{ request('to') }}"></div>
    </x-search-filter>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr><th scope="col">{{ __('Time') }}</th><th scope="col">{{ __('Person') }}</th><th scope="col">{{ __('Action') }}</th><th scope="col">{{ __('Record') }}</th><th scope="col">{{ __('Changes') }}</th></tr></thead>
      <tbody>
      @forelse($items as $item)
        <tr>
          <td data-label="{{ __('Time') }}" class="text-nowrap">{{ Khmer::datetime($item->created_at) }}@if($item->ip)<span class="sub">{{ $item->ip }}</span>@endif</td>
          <td data-label="{{ __('Person') }}">{{ $item->actor?->name ?? ($item->actor_id ? '#'.$item->actor_id : __('System')) }}<span class="sub">{{ $item->actor?->role_label }}</span></td>
          <td data-label="{{ __('Action') }}">{{ ActivityController::describe($item->action) }}</td>
          <td data-label="{{ __('Record') }}">{{ __($item->subject) }} <span class="sub">#{{ $item->reference }}</span></td>
          <td data-label="{{ __('Changes') }}">
            @if($item->changes)
              <details class="iis-changes">
                <summary>{{ trans_choice(':count field|:count fields', count($item->changes['after'] ?? $item->changes['before'] ?? []), ['count' => Khmer::digits(count($item->changes['after'] ?? $item->changes['before'] ?? []))]) }}</summary>
                <table>
                  <thead><tr><th scope="col">{{ __('Field') }}</th>@isset($item->changes['before'])<th scope="col">{{ __('Before') }}</th>@endisset @isset($item->changes['after'])<th scope="col">{{ __('After') }}</th>@endisset</tr></thead>
                  <tbody>
                  @foreach(array_keys(($item->changes['after'] ?? []) + ($item->changes['before'] ?? [])) as $field)
                    <tr><th scope="row"><code>{{ $field }}</code></th>
                      @isset($item->changes['before'])<td>{{ is_bool($v = $item->changes['before'][$field] ?? null) ? ($v ? 'true' : 'false') : ($v ?? '—') }}</td>@endisset
                      @isset($item->changes['after'])<td>{{ is_bool($v = $item->changes['after'][$field] ?? null) ? ($v ? 'true' : 'false') : ($v ?? '—') }}</td>@endisset
                    </tr>
                  @endforeach
                  </tbody>
                </table>
              </details>
            @else <span class="sub">—</span> @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5"><x-empty/></td></tr>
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
@endsection
