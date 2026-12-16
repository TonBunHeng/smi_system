@use('App\Support\Khmer')
<x-app-layout :title="__('Academic Years')">
<x-slot:header>
<x-page-header :title="__('Academic Years')" :subtitle="__('Cohorts are grouped by academic year. Only one year is current at a time.')"/>
</x-slot:header>
<div class="iis-grid iis-grid-aside">
  <x-card :title="trans_choice(':count academic year|:count academic years', $years->count(), ['count' => Khmer::digits($years->count())])" flush>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Period') }}</th><th scope="col" class="num">{{ __('Cohorts') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
        @forelse($years as $item)
          <tr>
            <td data-label="{{ __('Name') }}"><strong>{{ $item->name }}</strong></td>
            <td data-label="{{ __('Period') }}" @class(['is-empty' => ! $item->starts_on && ! $item->ends_on])>
              @if($item->starts_on || $item->ends_on)<span class="text-nowrap">{{ Khmer::date($item->starts_on) }} –</span> <span class="text-nowrap">{{ Khmer::date($item->ends_on) }}</span>@else<span class="iis-muted">{{ __('Not set') }}</span>@endif
            </td>
            <td data-label="{{ __('Cohorts') }}" class="num">{{ Khmer::digits($item->cohorts_count) }}</td>
            <td data-label="{{ __('Status') }}" @class(['is-empty' => ! $item->is_current])>@if($item->is_current)<span class="iis-badge tone-teal">{{ __('Current') }}</span>@endif</td>
            <td class="actions">
              @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('academic-years.edit', $item) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $item->name }}</span></a>@endif
              @if($access['delete'] && ! $item->cohorts_count)
                <form method="post" action="{{ route('academic-years.destroy', $item) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $item->name]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}</button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5"><x-empty :message="__('Add the first academic year.')"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </x-card>
  @if($access['create'])
  <form method="post" action="{{ route('academic-years.store') }}">
    @csrf
    <x-card :title="__('Add academic year')">
      @include('academic.forms.year', ['record' => $year])
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Add') }}</button></div>
    </x-card>
  </form>
  @endif
</div>
</x-app-layout>
