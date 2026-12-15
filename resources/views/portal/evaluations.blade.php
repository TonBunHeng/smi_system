@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Models\Evaluation')
@php
  $me = auth()->user();
  $title = $me->isStudent() ? __('Evaluations & Results') : ($me->isSupervisor() ? __('Student Evaluations') : __('Supervisor Evaluations'));
  $active = $placements->filter->isActive();
  $canGrade = ! $me->isStudent() && $active->isNotEmpty() && ($access['create'] ?? false) && $criteria->isNotEmpty();
  $pass = config('iis.pass_mark');
@endphp
@section('title', $title)
@section('page-head')
<x-page-header :title="$title" :subtitle="$me->isStudent() ? __('Your supervisor’s evaluations. The latest one is your final grade.') : __('Score each criterion. The latest evaluation of a placement is its final grade.')"/>
@endsection
@section('content')
<div class="{{ $canGrade ? 'iis-grid iis-grid-aside' : '' }}">
  <div>
    @forelse($reviews as $e)
      <x-card>
        <x-slot:actions>
          <span class="iis-grade">{{ Khmer::digits($e->grade) }}<small>/ {{ Khmer::digits(100) }}</small></span>
          @if($e->grade >= $pass)<x-status value="approved" :label="__('Passed')"/>@else<x-status value="rejected" :label="__('Failed')"/>@endif
        </x-slot:actions>
        <h2 class="iis-card-heading">{{ $me->isStudent() ? $e->registration->program->title : $e->registration->intern->name }}</h2>
        <p class="iis-help mt-0">{{ $me->isStudent() ? $e->registration->program->company->name : $e->registration->program->title }} · {{ Khmer::date($e->evaluated_at) }} · {{ $e->supervisor?->name ?? '—' }} · {{ __('Band') }} {{ Evaluation::band($e->grade) }}</p>
        <dl class="iis-dl">
          @forelse($e->scores as $s)
            <dt>{{ __($s->criterion?->name ?? '') }}</dt><dd>{{ Khmer::digits($s->score + 0) }} / {{ Khmer::digits(($s->criterion?->max_score ?? 5) + 0) }}</dd>
          @empty
            <dt>{{ __('Professionalism') }}</dt><dd>{{ Khmer::digits($e->professionalism) }} / {{ Khmer::digits(5) }}</dd>
            <dt>{{ __('Communication') }}</dt><dd>{{ Khmer::digits($e->communication) }} / {{ Khmer::digits(5) }}</dd>
            <dt>{{ __('Technical skills') }}</dt><dd>{{ Khmer::digits($e->technical ?? '—') }} / {{ Khmer::digits(5) }}</dd>
          @endforelse
        </dl>
        @if($e->notes)<p class="pre-line mt-3 mb-0">{{ $e->notes }}</p>@endif
      </x-card>
    @empty
      <x-card><x-empty :title="__('No evaluations yet')" :message="$me->isStudent() ? __('Your supervisor evaluates you near the end of the internship.') : null"/></x-card>
    @endforelse
    {{ $reviews->links('pagination::bootstrap-5') }}
  </div>

  @if($canGrade)
  <form method="post" action="{{ route('evaluations.store') }}">
    @csrf
    <x-card :title="__('New evaluation')">
      <x-field :label="__('Student')" for="registration_id" name="registration_id" required>
        <select class="iis-select" id="registration_id" name="registration_id" required>
          <option value="">{{ __('Select student') }}</option>
          @foreach($active as $p)<option value="{{ $p->id }}" @selected(old('registration_id', request('assignment')) == $p->id)>{{ $p->intern->name }} · {{ $p->program->title }}</option>@endforeach
        </select>
      </x-field>
      @foreach($criteria as $c)
        <x-field :label="__($c->name).' (0–'.($c->max_score + 0).')'" for="score-{{ $c->id }}" name="scores.{{ $c->id }}" required :help="$c->description ? __($c->description) : null">
          <input class="iis-input" type="number" id="score-{{ $c->id }}" name="scores[{{ $c->id }}]" min="0" max="{{ $c->max_score + 0 }}" step="0.1" value="{{ old('scores.'.$c->id) }}" required>
        </x-field>
      @endforeach
      <x-field :label="__('Feedback')" for="notes" name="notes" required>
        <textarea class="iis-textarea" id="notes" name="notes" rows="4" maxlength="3000" required>{{ old('notes') }}</textarea>
      </x-field>
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Save evaluation') }}</button></div>
    </x-card>
  </form>
  @endif
</div>
@endsection
