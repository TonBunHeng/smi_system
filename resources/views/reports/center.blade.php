@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Status')
@use('App\Support\Export')
@use('App\Models\Registration')
@php
  $admin = auth()->user()->isAdministrator();
  $heading = $admin ? __('Institutional Reports') : __('Reports');
  $report = $available[$key];
  $query = ['report' => $key] + $filters;
  $preview = $data['rows']->take(100);
@endphp
@section('title', $heading)
@section('page-head')
<x-page-header :title="$heading" :subtitle="$admin ? __('Tables built from current records. Download them as CSV, Excel or PDF.') : __('Reports about the students you supervise. Download them as CSV, Excel or PDF.')"/>
@endsection
@section('content')
<nav aria-label="{{ __('Report') }}">
  <ul class="iis-tabs">
    @foreach($available as $value => $item)
      <li><a href="{{ route($prefix.'.index', ['report' => $value]) }}" @if($key === $value) aria-current="page" @endif>{{ $item['title'] }}</a></li>
    @endforeach
  </ul>
</nav>
<x-card flush>
  <x-slot:filters>
    <form method="get" class="iis-filter" role="search" aria-label="{{ __('Filter the report') }}">
      <input type="hidden" name="report" value="{{ $key }}">
      @if(in_array('year', $report['filters'], true))
        <div class="iis-field"><label for="f-year">{{ __('Academic year') }}</label>
          <select class="iis-select" id="f-year" name="year"><option value="">{{ __('All years') }}</option>@foreach($years as $y)<option value="{{ $y->id }}" @selected(($filters['year'] ?? null) == $y->id)>{{ $y->name }}</option>@endforeach</select></div>
      @endif
      @if(in_array('department', $report['filters'], true))
        <div class="iis-field"><label for="f-department">{{ __('Department') }}</label>
          <select class="iis-select" id="f-department" name="department"><option value="">{{ __('All departments') }}</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(($filters['department'] ?? null) == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
      @endif
      @if(in_array('company', $report['filters'], true))
        <div class="iis-field"><label for="f-company">{{ __('Company') }}</label>
          <select class="iis-select" id="f-company" name="company"><option value="">{{ __('All companies') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(($filters['company'] ?? null) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
      @endif
      @if(in_array('status', $report['filters'], true))
        <div class="iis-field"><label for="f-status">{{ __('Status') }}</label>
          <select class="iis-select" id="f-status" name="status"><option value="">{{ __('All statuses') }}</option>@foreach(Registration::STATUSES as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? null) === $s)>{{ Status::label($s) }}</option>@endforeach</select></div>
      @endif
      @if(in_array('period', $report['filters'], true))
        <div class="iis-field"><label for="f-from">{{ __('From') }}</label><input class="iis-input" type="date" id="f-from" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div class="iis-field"><label for="f-to">{{ __('To') }}</label><input class="iis-input" type="date" id="f-to" name="to" value="{{ $filters['to'] ?? '' }}"></div>
      @endif
      <div class="iis-field iis-filter-actions"><button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button></div>
    </form>
  </x-slot:filters>
  <div class="iis-report-head">
    <div><h2>{{ $report['title'] }}</h2><p>{{ $report['description'] }}</p></div>
    <div class="iis-actions" role="group" aria-label="{{ __('Download') }}">
      @foreach(Export::FORMATS as $format => $label)
        <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route($prefix.'.export', ['report' => $key, 'format' => $format] + $filters) }}" @if($format === 'pdf') target="_blank" rel="noopener" @endif><x-icon name="download" :size="14"/> {{ $label }}</a>
      @endforeach
    </div>
  </div>
  @if($preview->isEmpty())
    <x-empty :title="__('No records match these filters')"/>
  @else
    <div class="iis-table-wrap">
      <table class="iis-table iis-table-compact">
        <thead><tr>@foreach($data['headings'] as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach($preview as $row)
            <tr>@foreach($row as $cell)<td @class(['num' => is_int($cell) || is_float($cell)])>{{ is_int($cell) || is_float($cell) ? Khmer::digits($cell) : ($cell ?? '—') }}</td>@endforeach</tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
  <x-slot:footer>
    <span>{{ $data['rows']->count() > $preview->count()
      ? __('Showing the first :shown of :total rows. Download the report for every row.', ['shown' => Khmer::digits($preview->count()), 'total' => Khmer::digits($data['rows']->count())])
      : trans_choice(':count row|:count rows', $data['rows']->count(), ['count' => Khmer::digits($data['rows']->count())]) }}</span>
  </x-slot:footer>
</x-card>
@endsection
