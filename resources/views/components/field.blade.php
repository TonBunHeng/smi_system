@props(['label', 'for', 'name' => null, 'required' => false, 'help' => null])
@php($error = $name ? $errors->first($name) : null)
<div {{ $attributes->merge(['class' => 'iis-field']) }}>
  <label for="{{ $for }}">{{ $label }}@if($required) <span class="req" aria-hidden="true">*</span>@endif</label>
  {{ $slot }}
  @if($help)<div class="iis-help" id="{{ $for }}-help">{{ $help }}</div>@endif
  @if($error)<div class="iis-error" id="{{ $for }}-error">{{ $error }}</div>@endif
</div>
