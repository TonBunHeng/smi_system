@extends('layouts.app')
@section('title',__('Evaluations'))
@section('content')
@if(auth()->user()->role!=='intern')
<details class="box record" open>
  <summary>{{ __('New evaluation') }}</summary>
  <p class="muted">{{ __('Three equal scores from 0 to 5. The latest grade counts.') }}</p>
  <form method="post" action="{{ route('evaluations.store') }}" class="entry">
    @csrf @include('portal.selector')
    @foreach(['professionalism'=>'Professionalism','communication'=>'Communication','technical'=>'Technical skills'] as $field=>$label)
      <label>{{ __($label) }}<input type="number" step="0.1" min="0" max="5" name="{{ $field }}" required></label>
    @endforeach
    <label class="wide">{{ __('Feedback') }}<textarea name="notes" required maxlength="3000"></textarea></label>
    <button class="btn-blue">{{ __('Save evaluation') }}</button>
  </form>
</details>
@endif
<div class="record-grid">
@forelse($reviews as $e)
  <section class="box record">
    <div class="record-head"><strong>{{ $e->registration->label }}</strong><span class="pill pill-active">{{ $e->grade }} / 100</span></div>
    <p class="muted">{{ $e->evaluated_at?->toDateString() }} · {{ __('Professionalism') }} {{ $e->professionalism }} · {{ __('Communication') }} {{ $e->communication }} · {{ __('Technical skills') }} {{ $e->technical }}</p>
    <p class="notes">{{ $e->notes }}</p>
  </section>
@empty <div class="empty-state">{{ __('No data.') }}</div> @endforelse
</div>
{{ $reviews->links('pagination::bootstrap-5') }}
@endsection
