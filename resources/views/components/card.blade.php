@props(['title' => null, 'flush' => false])
<section {{ $attributes->merge(['class' => 'iis-card']) }} @if($title) aria-label="{{ $title }}" @endif>
  @if($title || isset($actions))
    <header class="iis-card-head">
      @if($title)<h2>{{ $title }}</h2>@endif
      @isset($actions)<div class="iis-actions">{{ $actions }}</div>@endisset
    </header>
  @endif
  @isset($filters){{ $filters }}@endisset
  @if($flush){{ $slot }}@else<div class="iis-card-body">{{ $slot }}</div>@endif
  @isset($footer)<footer class="iis-table-foot">{{ $footer }}</footer>@endisset
</section>
