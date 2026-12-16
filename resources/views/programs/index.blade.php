@use('App\Support\Khmer')
@use('App\Support\Status')
<x-app-layout :title="__('Internship Programs')">
<x-slot:header>
<x-page-header :title="__('Internship Programs')" :subtitle="__('Internship programs offered by partner companies.')">
  @if($access['create'])
    <x-slot:actions><button type="button" class="iis-btn" data-dialog="program-dialog"><x-icon name="plus" :size="16"/> {{ __('Add program') }}</button></x-slot:actions>
  @endif
</x-page-header>
</x-slot:header>
<div class="iis-stats">
  <x-stat :label="__('Open')" :value="Khmer::digits($stats['open'])" :href="route('programs.index', ['status' => 'open'])"/>
  <x-stat :label="__('Draft')" :value="Khmer::digits($stats['draft'])" :href="route('programs.index', ['status' => 'draft'])" tone="navy"/>
  <x-stat :label="__('Closed')" :value="Khmer::digits($stats['closed'])" :href="route('programs.index', ['status' => 'closed'])" tone="info"/>
  <x-stat :label="__('Ending within 7 days')" :value="Khmer::digits($stats['soon'])" :href="route('programs.index', ['soon' => 1])" :tone="$stats['soon'] ? 'warning' : null"/>
</div>
@error('program')<div class="iis-alert iis-alert-danger" role="alert">{{ $message }}</div>@enderror
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Program, department or company')">
      <div class="iis-field"><label for="f-company">{{ __('Company') }}</label>
        <select class="iis-select" id="f-company" name="company"><option value="">{{ __('All companies') }}</option>@foreach($companyFilter as $company)<option value="{{ $company->id }}" @selected(request('company') == $company->id)>{{ $company->name }}</option>@endforeach</select></div>
      <div class="iis-field"><label for="f-status">{{ __('Status') }}</label>
        <select class="iis-select" id="f-status" name="status"><option value="">{{ __('All statuses') }}</option>@foreach(['open', 'draft', 'closed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ Status::label($s) }}</option>@endforeach</select></div>
      @if(request('soon'))<input type="hidden" name="soon" value="1">@endif
    </x-search-filter>
  </x-slot:filters>
  @if(request('soon'))
    <p class="iis-filter-note">{{ __('Showing open programs that end by :date.', ['date' => Khmer::date($soonUntil)]) }} <a href="{{ route('programs.index', request()->except('soon', 'page')) }}">{{ __('Show all') }}</a></p>
  @endif
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Company') }}</th><th scope="col">{{ __('Period') }}</th>
        <th scope="col" class="num">{{ __('Placed') }}</th><th scope="col" class="num">{{ __('Waiting for review') }}</th>
        <th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr></thead>
      <tbody>
      @forelse($programs as $program)
        <tr>
          <td data-label="{{ __('Program') }}"><a href="{{ route('programs.show', $program) }}">{{ $program->title }}</a><span class="sub">{{ $program->department ?: '—' }} · {{ $program->employment_type === 'part_time' ? __('Part time') : __('Full time') }}</span></td>
          <td data-label="{{ __('Company') }}" class="iis-col-company">{{ $program->company?->name ?? '—' }}</td>
          <td data-label="{{ __('Period') }}"><span class="text-nowrap">{{ Khmer::date($program->start_date) }} –</span> <span class="text-nowrap">{{ Khmer::date($program->end_date) }}</span></td>
          <td data-label="{{ __('Placed') }}" class="num text-nowrap">{{ Khmer::digits($program->placed_count) }} <span class="iis-of">{{ __('of :max', ['max' => Khmer::digits($program->slots)]) }}</span></td>
          <td data-label="{{ __('Waiting for review') }}" class="num">{{ Khmer::digits($program->waiting_count) }}</td>
          <td data-label="{{ __('Status') }}"><x-status :value="$program->status"/></td>
          <td class="actions">
            @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('programs.edit', $program) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $program->title }}</span></a>@endif
            @if($access['delete'] && ! $program->placed_count && ! $program->waiting_count)
              <form method="post" action="{{ route('programs.destroy', $program) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $program->title]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}<span class="visually-hidden"> {{ $program->title }}</span></button></form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="7"><x-empty :title="__('No programs')" :message="$access['create'] ? __('Add the first internship program.') : null"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($programs->hasPages())
    <x-slot:footer>
      <span>{{ Khmer::digits(__('Showing :from–:to of :total', ['from' => $programs->firstItem(), 'to' => $programs->lastItem(), 'total' => $programs->total()])) }}</span>
      {{ $programs->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>

@if($access['create'])
<dialog class="iis-dialog iis-dialog-wide" id="program-dialog" aria-labelledby="program-title" @if($errors->hasAny(['title', 'company_id', 'department', 'start_date', 'end_date', 'slots', 'employment_type', 'status', 'description'])) data-open @endif>
<form method="post" action="{{ route('programs.store') }}">
  @csrf
  <h2 id="program-title">{{ __('Add program') }}</h2>
  <div class="iis-dialog-body">@include('programs.form')</div>
  <div class="iis-form-actions">
    <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
    <button class="iis-btn" type="submit">{{ __('Save') }}</button>
  </div>
</form>
</dialog>
@endif
</x-app-layout>
