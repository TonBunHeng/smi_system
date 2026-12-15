@extends('layouts.app')
@use('App\Support\Khmer')
@section('title', __('Evaluation Criteria'))
@section('page-head')
<x-page-header :title="__('Evaluation Criteria')" :subtitle="__('Supervisors score each active criterion. The grade out of 100 is the weighted share of each maximum score.')"/>
@endsection
@section('content')
<div class="iis-grid iis-grid-aside">
  <x-card flush>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Criterion') }}</th><th scope="col" class="num">{{ __('Maximum score') }}</th><th scope="col" class="num">{{ __('Weight') }}</th><th scope="col" class="num">{{ __('Share of grade') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
        @forelse($criteria as $item)
          <tr>
            <td data-label="{{ __('Criterion') }}">{{ __($item->name) }}<span class="sub">{{ $item->description ? __($item->description) : '' }}</span></td>
            <td data-label="{{ __('Maximum score') }}" class="num">{{ Khmer::digits($item->max_score + 0) }}</td>
            <td data-label="{{ __('Weight') }}" class="num">{{ Khmer::digits($item->weight) }}</td>
            <td data-label="{{ __('Share of grade') }}" class="num">{{ $item->active && $weights ? Khmer::digits(round($item->weight / $weights * 100)).'%' : '—' }}</td>
            <td data-label="{{ __('Status') }}"><x-status :value="$item->active ? 'active' : 'inactive'"/></td>
            <td class="actions">
              @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('criteria.edit', $item) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $item->name }}</span></a>@endif
              @if($access['delete'] && ! $item->scores_count)
                <form method="post" action="{{ route('criteria.destroy', $item) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $item->name]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}<span class="visually-hidden"> {{ $item->name }}</span></button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6"><x-empty :message="__('Add the first criterion.')"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    <x-slot:footer><span class="iis-help m-0">{{ __('Changes apply to new evaluations. Grades already given do not change.') }}</span></x-slot:footer>
  </x-card>
  @if($access['create'])
  <form method="post" action="{{ route('criteria.store') }}">
    @csrf
    <x-card :title="__('Add criterion')">
      @include('assessment.form')
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Add') }}</button></div>
    </x-card>
  </form>
  @endif
</div>
@endsection
