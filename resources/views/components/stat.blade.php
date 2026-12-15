@props(['label', 'value', 'hint' => null, 'href' => null, 'tone' => null])
<div {{ $attributes->merge(['class' => 'iis-stat'.($tone ? ' tone-'.$tone : '')]) }}>
  @if($href)<a href="{{ $href }}">@endif
  <span>{{ $label }}</span>
  <strong>{{ $value }}</strong>
  @if($hint)<small>{{ $hint }}</small>@endif
  @if($href)</a>@endif
</div>
