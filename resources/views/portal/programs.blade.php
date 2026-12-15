@extends('layouts.app')
@section('title',__('Programs'))
@section('content')
<div class="record-grid">
@forelse($programs as $program)
<section class="box record">
  <div class="record-head"><h2>{{ $program->title }}</h2><span class="pill">{{ $program->company->name }}</span></div>
  <p>{{ $program->description }}</p>
  <p class="muted">{{ $program->department }} · {{ $program->start_date }} — {{ $program->end_date }}</p>
  @if(isset($applications[$program->id]))
    <span class="pill">{{ __($applications[$program->id]->status) }}</span>
  @elseif($permissions['registrations']['create'])
    <form method="post" action="{{ route('opportunities.apply',$program) }}" class="mt-3">@csrf<button class="btn-blue">{{ __('Apply') }}</button></form>
  @endif
</section>
@empty <div class="empty-state">{{ __('No data.') }}</div> @endforelse
</div>
@foreach($applications as $item)
  @unless($programs->contains('id',$item->program_id))
    <div class="box record">{{ $item->program->title }} · {{ __($item->status) }}</div>
  @endunless
@endforeach
@endsection
