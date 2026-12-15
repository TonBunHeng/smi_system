{{-- A GET filter bar: a search box plus any extra fields in the slot. "keep" lists query parameters to preserve (e.g. a tab). --}}
@props(['placeholder' => null, 'keep' => []])
@php($kept = request()->only($keep))
<form method="get" action="{{ url()->current() }}" class="iis-filter" role="search">
  @foreach($kept as $key => $value)
    @unless(is_array($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endunless
  @endforeach
  <div class="iis-field iis-search">
    <label for="filter-q">{{ __('Search') }}</label>
    <input class="iis-input" type="search" id="filter-q" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder ?? __('Search') }}">
  </div>
  {{ $slot }}
  <button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button>
  @if(count(request()->except(['page', ...$keep])))
    <a class="iis-btn iis-btn-link" href="{{ url()->current().($kept ? '?'.http_build_query($kept) : '') }}">{{ __('Reset') }}</a>
  @endif
</form>
