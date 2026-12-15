@extends('layouts.app')
@use('App\Support\Khmer')
@php($title = auth()->user()->isSupervisor() ? __('Internship Monitoring') : __('Student Progress'))
@section('title', $title)
@section('page-head')
<x-page-header :title="$title" :subtitle="__('Running placements: time elapsed, attendance, weekly reports and evaluation.')"/>
@endsection
@section('content')
@if($attention)
  <div class="iis-alert iis-alert-warning" role="status">
    {{ trans_choice(':count placement needs attention.|:count placements need attention.', $attention, ['count' => Khmer::digits($attention)]) }}
    @unless(request()->boolean('attention'))<a href="{{ route('progress.index', ['attention' => 1]) }}">{{ __('Show them') }}</a>@endunless
  </div>
@endif
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Student name or ID')">
      <div class="iis-field iis-check"><input type="checkbox" id="filter-attention" name="attention" value="1" @checked(request()->boolean('attention'))><label for="filter-attention">{{ __('Needs attention') }}</label></div>
    </x-search-filter>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Student') }}</th><th scope="col" style="min-width:150px">{{ __('Period elapsed') }}</th>
        <th scope="col" class="num">{{ __('Days') }}</th><th scope="col" class="num">{{ __('Hours') }}</th>
        <th scope="col">{{ __('Weekly reports') }}</th><th scope="col">{{ __('Final report') }}</th><th scope="col" class="num">{{ __('Grade') }}</th><th scope="col">{{ __('Attention') }}</th>
      </tr></thead>
      <tbody>
      @forelse($rows as $p)
        <tr>
          <td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $p) }}">{{ $p->intern->name }}</a><span class="sub">{{ $p->program->title }} · {{ $p->program->company->name }}</span></td>
          <td data-label="{{ __('Period elapsed') }}">
            <div class="iis-progress" role="progressbar" aria-valuenow="{{ $p->elapsed }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Period elapsed') }}"><span style="width: {{ $p->elapsed }}%"></span></div>
            <span class="sub">{{ Khmer::digits($p->elapsed) }}% · {{ Khmer::range($p->program->start_date, $p->program->end_date) }}</span>
          </td>
          <td data-label="{{ __('Days') }}" class="num">{{ Khmer::digits($p->days) }}<span class="sub">{{ $p->last_attended ? Khmer::date($p->last_attended) : '—' }}</span></td>
          <td data-label="{{ __('Hours') }}" class="num">{{ Khmer::digits($p->hours) }}</td>
          <td data-label="{{ __('Weekly reports') }}">{{ __(':sent of :due sent', ['sent' => Khmer::digits($p->weekly_sent), 'due' => Khmer::digits($p->weeks_due)]) }}<span class="sub">{{ __(':count approved', ['count' => Khmer::digits($p->weekly_approved)]) }}</span></td>
          <td data-label="{{ __('Final report') }}">@if($p->final_status)<x-status :value="$p->final_status"/>@else{{ __('Not submitted') }}@endif</td>
          <td data-label="{{ __('Grade') }}" class="num">{{ $p->evaluation ? Khmer::digits($p->evaluation->grade) : '—' }}</td>
          <td data-label="{{ __('Attention') }}">
            @if($p->issues)<ul class="iis-issues">@foreach($p->issues as $issue)<li>{{ $issue }}</li>@endforeach</ul>@else<x-status value="active" :label="__('On track')"/>@endif
          </td>
        </tr>
      @empty
        <tr><td colspan="8"><x-empty :title="__('No running placements')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</x-card>
@endsection
