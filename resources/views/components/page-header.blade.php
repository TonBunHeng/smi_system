@props(['title', 'subtitle' => null])
<div {{ $attributes->merge(['class' => 'iis-page-head']) }}>
  <div>
    <h1>{{ $title }}</h1>
    @if($subtitle)<p>{{ $subtitle }}</p>@endif
  </div>
  @isset($actions)<div class="iis-actions">{{ $actions }}</div>@endisset
</div>
