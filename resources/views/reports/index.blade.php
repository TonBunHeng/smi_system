@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Status')
@php($title = ['weekly' => __('Weekly Reports'), 'final' => __('Final Reports')][$type] ?? __('Reports'))
@section('title', $title)
@section('page-head')
<x-page-header :title="$title" :subtitle="__('Reports submitted by students, with the supervisor review status.')">
  <x-slot:actions>
    @foreach(\App\Support\Export::FORMATS as $format => $label)
      <a class="iis-btn iis-btn-secondary" href="{{ route('reports.export', ['format' => $format] + request()->except(['page', 'format'])) }}" @if($format === 'pdf') target="_blank" rel="noopener" @endif><x-icon name="download" :size="16"/> {{ $label }}</a>
    @endforeach
  </x-slot:actions>
</x-page-header>
@endsection
@section('content')
<div class="iis-stats">
  <x-stat :label="__('Submitted reports')" :value="Khmer::digits($stats['total'])"/>
  <x-stat :label="__('Awaiting review')" :value="Khmer::digits($stats['pending'])" :tone="$stats['pending'] ? 'warning' : null" :href="route('reports.index', array_merge(request()->query(), ['status' => 'pending']))"/>
  <x-stat :label="__('Approval rate')" :value="Khmer::digits($stats['rate'])" tone="info"/>
</div>
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Title, student name or ID')" :keep="['type']">
      <div class="iis-field">
        <label for="filter-status">{{ __('Status') }}</label>
        <select class="iis-select" id="filter-status" name="status">
          <option value="">{{ __('All statuses') }}</option>
          @foreach(['pending', 'approved', 'rejected'] as $value)<option value="{{ $value }}" @selected(request('status') === $value)>{{ Status::label($value) }}</option>@endforeach
        </select>
      </div>
      <div class="iis-field">
        <label for="filter-period">{{ __('Period') }}</label>
        <select class="iis-select" id="filter-period" name="period">
          @foreach(['all' => __('All'), 'month' => __('This month'), 'last' => __('Last month'), 'year' => __('This year')] as $key => $label)<option value="{{ $key }}" @selected(request('period', 'all') === $key)>{{ $label }}</option>@endforeach
        </select>
      </div>
      <div class="iis-field">
        <label for="filter-company">{{ __('Company') }}</label>
        <select class="iis-select" id="filter-company" name="company">
          <option value="">{{ __('All companies') }}</option>
          @foreach($companies as $c)<option value="{{ $c->id }}" @selected(request('company') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
      </div>
    </x-search-filter>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Report') }}</th><th scope="col">{{ __('Company') }}</th>
        <th scope="col">{{ __('Submitted') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr></thead>
      <tbody>
      @forelse($reports as $r)
        <tr>
          <td data-label="{{ __('Student') }}">{{ $r->intern?->name }}<span class="sub">{{ $r->intern?->student_id }}</span></td>
          <td data-label="{{ __('Report') }}"><a href="{{ route('reports.show', ['report' => $r, 'type' => $r->type]) }}">{{ $r->heading }}</a><span class="sub">{{ $r->title }}</span></td>
          <td data-label="{{ __('Company') }}">{{ $r->company?->name ?? '—' }}</td>
          <td data-label="{{ __('Submitted') }}">{{ Khmer::date($r->submitted_at) }}</td>
          <td data-label="{{ __('Status') }}"><x-status :value="$r->status"/></td>
          <td class="actions">
            @if($access['edit'] && $r->status === 'pending')
              <form method="post" action="{{ route('reports.approve', $r) }}" class="d-inline">@csrf<button class="iis-btn iis-btn-sm">{{ __('Approve') }}<span class="visually-hidden"> {{ $r->title }}</span></button></form>
              <x-reason-action :action="route('reports.reject', $r)" :label="__('Reject')" :subject="$r->title" :required="false" :title="__('Reject report')" :message="__('The student sees this feedback and can revise the report.')"/>
            @endif
            <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('reports.show', ['report' => $r, 'type' => $r->type]) }}">{{ __('View') }}<span class="visually-hidden"> {{ $r->title }}</span></a>
          </td>
        </tr>
      @empty
        <tr><td colspan="6"><x-empty :title="__('No reports in this list')" :message="__('Change the filters or the period.')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($reports->hasPages())
    <x-slot:footer>
      <span>{{ __('Showing :from–:to of :total', ['from' => $reports->firstItem(), 'to' => $reports->lastItem(), 'total' => $reports->total()]) }}</span>
      {{ $reports->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>
@endsection
