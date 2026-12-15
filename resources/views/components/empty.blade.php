@props(['title' => null, 'message' => null])
<div {{ $attributes->merge(['class' => 'iis-empty']) }}>
  <strong>{{ $title ?? __('No records found') }}</strong>
  @if($message)<span>{{ $message }}</span>@endif
  {{ $slot }}
</div>
