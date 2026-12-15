@props(['value', 'label' => null])
<span {{ $attributes->merge(['class' => 'iis-badge tone-'.\App\Support\Status::tone($value)]) }}>{{ $label ?? \App\Support\Status::label($value) }}</span>
