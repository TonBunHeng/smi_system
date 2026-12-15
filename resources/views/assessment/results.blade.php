@extends('layouts.app')
@use('App\Support\Khmer')
@section('title', __('Final Results'))
@section('page-head')
<x-page-header :title="__('Final Results')" :subtitle="__('The latest evaluation of each placement. The pass mark is :mark out of 100.', ['mark' => Khmer::digits($pass + 0)])">
  <x-slot:actions><button type="button" class="iis-btn iis-btn-secondary" onclick="window.print()"><x-icon name="file" :size="16"/> {{ __('Print / PDF') }}</button></x-slot:actions>
</x-page-header>
@endsection
@section('content')
<div class="iis-stats">
  <x-stat :label="__('Placements')" :value="Khmer::digits($summary['total'])"/>
  <x-stat :label="__('Passed')" :value="Khmer::digits($summary['passed'])" :href="route('results.index', array_merge(request()->query(), ['result' => 'passed']))"/>
  <x-stat :label="__('Failed')" :value="Khmer::digits($summary['failed'])" :tone="$summary['failed'] ? 'danger' : null" :href="route('results.index', array_merge(request()->query(), ['result' => 'failed']))"/>
  <x-stat :label="__('Not evaluated')" :value="Khmer::digits($summary['not_evaluated'])" :tone="$summary['not_evaluated'] ? 'warning' : null" :href="route('results.index', array_merge(request()->query(), ['result' => 'not_evaluated']))"/>
  <x-stat :label="__('Average grade')" :value="$summary['average'] !== null ? Khmer::digits(round($summary['average'], 1)) : '—'" tone="info"/>
</div>
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Student, student ID or program')">
      <div class="iis-field">
        <label for="filter-result">{{ __('Result') }}</label>
        <select class="iis-select" id="filter-result" name="result">
          <option value="">{{ __('All results') }}</option>
          @foreach(['passed' => __('Passed'), 'failed' => __('Failed'), 'not_evaluated' => __('Not evaluated')] as $key => $label)<option value="{{ $key }}" @selected(request('result') === $key)>{{ $label }}</option>@endforeach
        </select>
      </div>
      <div class="iis-field">
        <label for="filter-cohort">{{ __('Cohort') }}</label>
        <select class="iis-select" id="filter-cohort" name="cohort">
          <option value="">{{ __('All cohorts') }}</option>
          @foreach($cohorts as $group)<option value="{{ $group->id }}" @selected(request('cohort') == $group->id)>{{ $group->label }}</option>@endforeach
        </select>
      </div>
    </x-search-filter>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Program') }}</th><th scope="col" class="num">{{ __('Hours') }}</th>
        <th scope="col">{{ __('Final report') }}</th><th scope="col" class="num">{{ __('Grade') }}</th><th scope="col">{{ __('Result') }}</th><th scope="col">{{ __('Status') }}</th>
      </tr></thead>
      <tbody>
      @forelse($rows as $p)
        <tr>
          <td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $p) }}">{{ $p->intern->name }}</a><span class="sub">{{ $p->intern->student_id ?: $p->intern->email }}</span></td>
          <td data-label="{{ __('Program') }}">{{ $p->program->title }}<span class="sub">{{ $p->program->company->name }}</span></td>
          <td data-label="{{ __('Hours') }}" class="num">{{ Khmer::digits($p->hours) }}</td>
          <td data-label="{{ __('Final report') }}">{{ $p->final_approved ? __('Approved') : __('Not yet approved') }}</td>
          <td data-label="{{ __('Grade') }}" class="num">@if($p->grade !== null){{ Khmer::digits($p->grade) }} <span class="sub">{{ $p->band }}</span>@else — @endif</td>
          <td data-label="{{ __('Result') }}">
            @if($p->result === 'passed')<x-status value="approved" :label="__('Passed')"/>@elseif($p->result === 'failed')<x-status value="rejected" :label="__('Failed')"/>@else<x-status value="pending" :label="__('Not evaluated')"/>@endif
          </td>
          <td data-label="{{ __('Status') }}"><x-status :value="$p->status"/>@if($p->certificate)<span class="sub">{{ __('Certificate issued') }}</span>@endif</td>
        </tr>
      @empty
        <tr><td colspan="7"><x-empty :title="__('No results')" :message="__('Change the filters.')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</x-card>
@endsection
