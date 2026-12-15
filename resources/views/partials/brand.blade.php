<div class="brand">
  @if($logo = \App\Models\Setting::get('logo'))
    <img src="{{ asset('storage/'.$logo) }}" width="40" height="40" alt="">
  @else
    <span class="brand-mark"><x-icon name="cap" :size="27"/></span>
  @endif
  <strong>{{ $name }}</strong>
</div>
