@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Models\Registration')
@section('title', __('My Applications'))
@section('page-head')
<x-page-header :title="__('My Applications')" :subtitle="__('Every application you have sent, with its current status. You can withdraw an application while it is being reviewed.')">
  <x-slot:actions><a class="iis-btn" href="{{ route('opportunities.index') }}">{{ __('Internship Programs') }}</a></x-slot:actions>
</x-page-header>
@endsection
@section('content')
<x-card flush>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Applied on') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Details') }}</th>
        <th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr></thead>
      <tbody>
      @forelse($rows as $r)
        <tr>
          <td data-label="{{ __('Program') }}">{{ $r->program?->title }}<span class="sub">{{ $r->program?->company?->name }}</span></td>
          <td data-label="{{ __('Applied on') }}" class="text-nowrap">{{ Khmer::date($r->applied_at ?? $r->created_at) }}</td>
          <td data-label="{{ __('Status') }}"><x-status :value="$r->status"/></td>
          <td data-label="{{ __('Details') }}">
            @if($r->status === 'cancelled'){{ $r->cancelled_reason ?: '—' }}<span class="sub">{{ Khmer::date($r->cancelled_at) }}</span>
            @elseif($r->status === 'rejected'){{ $r->notes ?: __('Not accepted') }}
            @elseif($r->supervisor){{ __('Supervisor') }}: {{ $r->supervisor->name }}
            @else — @endif
          </td>
          <td class="actions">
            @if(in_array($r->status, Registration::PLACED, true) || ($r->status === 'cancelled' && $r->reviewed_at))
              <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('placements.show', $r) }}">{{ __('View') }}<span class="visually-hidden"> {{ $r->program?->title }}</span></a>
            @endif
            @if(in_array($r->status, Registration::OPEN, true))
              <x-reason-action :action="route('my-applications.cancel', $r)" :label="__('Withdraw')" :subject="$r->program?->title" :required="false" :title="__('Withdraw application')" :message="__('The internship office is told that you withdrew. You cannot apply to the same program again, but you can apply to other open programs.')"/>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5"><x-empty :title="__('No applications yet')" :message="__('Browse the open programs and send an application.')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</x-card>
@endsection
