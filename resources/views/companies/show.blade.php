@extends('layouts.app')
@use('App\Support\Khmer')
@section('title', $company->name)
@section('page-head')
<x-page-header :title="$company->name" :subtitle="$company->industry">
  <x-slot:actions>
    @if($access['edit'])
      <a class="iis-btn iis-btn-secondary" href="{{ route('companies.edit', $company) }}"><x-icon name="edit" :size="16"/> {{ __('Edit') }}</a>
      <form method="post" action="{{ route('companies.suspend', $company) }}" @if($company->status !== 'inactive') data-confirm="{{ __('Suspend the partnership with :name? Its programs stay on record.', ['name' => $company->name]) }}" @endif>@csrf
        <button class="iis-btn {{ $company->status === 'inactive' ? '' : 'iis-btn-danger' }}">{{ $company->status === 'inactive' ? __('Resume partnership') : __('Suspend partnership') }}</button>
      </form>
    @endif
  </x-slot:actions>
</x-page-header>
@endsection
@section('content')
<div class="iis-stats">
  <x-stat :label="__('Students on placement')" :value="Khmer::digits($working->count())"/>
  <x-stat :label="__('Completed internships')" :value="Khmer::digits($completed)" tone="navy"/>
  <x-stat :label="__('Completion rate')" :value="$rate === null ? '—' : Khmer::digits($rate).'%'" tone="info"/>
  <x-stat :label="__('Programs')" :value="Khmer::digits($company->programs_count)"/>
</div>
<div class="iis-grid iis-grid-aside">
  <div class="iis-stack">
    <x-card :title="__('Students on placement')" flush>
      @if($working->isEmpty())
        <x-empty :title="__('No students are on placement here')"/>
      @else
        <div class="iis-table-wrap">
          <table class="iis-table stack">
            <thead><tr><th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Supervisor') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
            <tbody>
            @foreach($working as $r)
              <tr>
                <td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $r) }}">{{ $r->intern?->name }}</a></td>
                <td data-label="{{ __('Program') }}">{{ $r->program?->title }}<span class="sub">{{ Khmer::date($r->program?->start_date) }} – {{ Khmer::date($r->program?->end_date) }}</span></td>
                <td data-label="{{ __('Supervisor') }}">{{ $r->supervisor?->name ?? '—' }}</td>
                <td data-label="{{ __('Status') }}"><x-status :value="$r->status"/></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </x-card>
    <x-card :title="__('Internship programs')" flush>
      @if($programs->isEmpty())
        <x-empty :title="__('No programs yet')"/>
      @else
        <ul class="iis-list">
          @foreach($programs as $program)
            <li><a href="{{ route('programs.show', $program) }}">{{ $program->title }}</a><span class="sub">{{ Khmer::date($program->start_date) }} – {{ Khmer::date($program->end_date) }} · {{ trans_choice(':count student|:count students', $program->placed_count, ['count' => Khmer::digits($program->placed_count)]) }}</span><x-status :value="$program->status"/></li>
          @endforeach
        </ul>
      @endif
    </x-card>
  </div>
  <x-card :title="__('Details')">
    <div class="iis-entity mb-3">
      @if($company->logo_url)<img class="iis-logo iis-logo-lg" src="{{ $company->logo_url }}" alt="">@else<span class="iis-logo iis-logo-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}</span>@endif
      <x-status :value="$company->status"/>
    </div>
    <dl class="iis-dl">
      <dt>{{ __('Contact person') }}</dt><dd>{{ $company->contact_name ?: '—' }}@if($company->contact_email)<span class="sub">{{ $company->contact_email }}</span>@endif</dd>
      <dt>{{ __('Phone') }}</dt><dd>{{ $company->phone ?: '—' }}</dd>
      <dt>{{ __('Email') }}</dt><dd>{{ $company->email ?: '—' }}</dd>
      <dt>{{ __('Address') }}</dt><dd>{{ $company->address ?: '—' }}</dd>
      <dt>{{ __('Maximum students') }}</dt><dd>{{ $company->max_interns ? Khmer::digits($company->max_interns) : __('No limit') }}</dd>
      <dt>{{ __('Partner since') }}</dt><dd>{{ Khmer::date($company->created_at) }}</dd>
    </dl>
    @if($company->description)<p class="mt-3 mb-0 iis-notice-body">{!! nl2br(e($company->description)) !!}</p>@endif
  </x-card>
</div>
@endsection
