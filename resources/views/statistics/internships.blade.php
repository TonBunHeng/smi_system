@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Export')
@use('App\Http\Controllers\StatisticsController')
@section('title', __('Internship Statistics'))
@section('page-head')
<x-page-header :title="__('Internship Statistics')" :subtitle="trans_choice('Outcomes of :count placement, compared by group.|Outcomes of :count placements, compared by group.', $total, ['count' => Khmer::digits($total)])">
  <x-slot:actions>
    @foreach(Export::FORMATS as $format => $label)
      <a class="iis-btn iis-btn-secondary" href="{{ route('analytics.index', ['by' => $by, 'format' => $format]) }}" @if($format === 'pdf') target="_blank" rel="noopener" @endif><x-icon name="download" :size="14"/> {{ $label }}</a>
    @endforeach
  </x-slot:actions>
</x-page-header>
@endsection
@section('content')
<nav aria-label="{{ __('Compare by') }}">
  <ul class="iis-tabs">
    @foreach(StatisticsController::GROUPS as $value => $label)
      <li><a href="{{ route('analytics.index', ['by' => $value]) }}" @if($by === $value) aria-current="page" @endif>{{ __($label) }}</a></li>
    @endforeach
  </ul>
</nav>
<x-card flush>
  @if($rows->isEmpty())
    <x-empty :title="__('No placements yet')"/>
  @else
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr>
          <th scope="col">{{ __(StatisticsController::GROUPS[$by]) }}</th><th scope="col" class="num">{{ __('Placements') }}</th><th scope="col" class="num">{{ __('Running') }}</th>
          <th scope="col" class="num">{{ __('Completed') }}</th><th scope="col">{{ __('Completion rate') }}</th><th scope="col" class="num">{{ __('Hours') }}</th>
          <th scope="col" class="num">{{ __('Average grade') }}</th><th scope="col" class="num">{{ __('Pass rate') }}</th>
        </tr></thead>
        <tbody>
        @foreach($rows as $r)
          <tr>
            <th scope="row" data-label="{{ __(StatisticsController::GROUPS[$by]) }}">{{ $r['name'] }}</th>
            <td data-label="{{ __('Placements') }}" class="num">{{ Khmer::digits($r['total']) }}</td>
            <td data-label="{{ __('Running') }}" class="num">{{ Khmer::digits($r['running']) }}</td>
            <td data-label="{{ __('Completed') }}" class="num">{{ Khmer::digits($r['completed']) }}@if($r['cancelled'])<span class="sub">{{ __(':count cancelled', ['count' => Khmer::digits($r['cancelled'])]) }}</span>@endif</td>
            <td data-label="{{ __('Completion rate') }}">
              @if($r['rate'] === null)<span class="sub">{{ __('None finished yet') }}</span>
              @else<div class="iis-progress" role="progressbar" aria-valuenow="{{ $r['rate'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Completion rate') }}"><span style="width: {{ $r['rate'] }}%"></span></div><span class="sub">{{ Khmer::digits($r['rate']) }}%</span>@endif
            </td>
            <td data-label="{{ __('Hours') }}" class="num">{{ Khmer::digits(number_format($r['hours'], 1)) }}</td>
            <td data-label="{{ __('Average grade') }}" class="num">{{ $r['grade'] === null ? '—' : Khmer::digits($r['grade']) }}</td>
            <td data-label="{{ __('Pass rate') }}" class="num">{{ $r['pass'] === null ? '—' : Khmer::digits($r['pass']).'%' }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  @endif
  <x-slot:footer><span class="iis-help m-0">{{ __('Completion rate = completed ÷ (completed + cancelled). Pass rate uses the pass mark of :mark.', ['mark' => Khmer::digits(config('iis.pass_mark'))]) }}</span></x-slot:footer>
</x-card>
@endsection
