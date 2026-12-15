@use('App\Support\Khmer')
@use('Illuminate\Support\Carbon')
<x-app-layout :title="__('Internship Programs')">
<x-slot:header>
<x-page-header :title="__('Internship Programs')" :subtitle="__('Programs open for applications. Each program accepts applications until its end date.')">
  @if(Route::has('my-applications.index') && auth()->user()->hasPermission('registrations'))
    <x-slot:actions><a class="iis-btn iis-btn-secondary" href="{{ route('my-applications.index') }}">{{ __('My Applications') }}</a></x-slot:actions>
  @endif
</x-page-header>
</x-slot:header>
@error('program')<div class="iis-alert iis-alert-danger" role="alert">{{ $message }}</div>@enderror
@if($current)
  <div class="iis-alert iis-alert-info" role="note">
    <span>{{ __('You are already placed with :company (:program).', ['company' => $current->program?->company?->name, 'program' => $current->program?->title]) }}</span>
  </div>
@endif
<x-card flush class="mb-3">
  <x-slot:filters>
    <x-search-filter :placeholder="__('Program, company or department')">
      <div class="iis-field"><label for="f-department">{{ __('Department') }}</label>
        <select class="iis-select" id="f-department" name="department"><option value="">{{ __('All departments') }}</option>@foreach($departments as $department)<option value="{{ $department }}" @selected(request('department') === $department)>{{ $department }}</option>@endforeach</select></div>
      <div class="iis-field"><label for="f-type">{{ __('Schedule') }}</label>
        <select class="iis-select" id="f-type" name="type"><option value="">{{ __('All schedules') }}</option><option value="full_time" @selected(request('type') === 'full_time')>{{ __('Full time') }}</option><option value="part_time" @selected(request('type') === 'part_time')>{{ __('Part time') }}</option></select></div>
    </x-search-filter>
  </x-slot:filters>
</x-card>
@if($programs->isEmpty())
  <x-card><x-empty :title="__('No open programs')" :message="request()->hasAny(['q', 'department', 'type']) ? __('Try other filters.') : __('New programs appear here when they open.')"/></x-card>
@else
  <p class="iis-help mb-2" role="status">{{ trans_choice(':count program open|:count programs open', $programs->count(), ['count' => Khmer::digits($programs->count())]) }}</p>
  <ul class="iis-cards">
    @foreach($programs as $program)
      @php
        $application = $applications[$program->id] ?? null;
        $left = max(0, $program->slots - $program->taken_count);
        $days = (int) $today->diffInDays(Carbon::parse($program->end_date), false);
      @endphp
      <li class="iis-card iis-offer">
        <div class="iis-offer-head">
          <h2 id="program-{{ $program->id }}">{{ $program->title }}</h2>
          <span class="sub">{{ $program->company?->name }}@if($program->company?->industry) · {{ $program->company->industry }}@endif</span>
        </div>
        <dl class="iis-offer-facts">
          <div><dt>{{ __('Department') }}</dt><dd>{{ $program->department ?: '—' }}</dd></div>
          <div><dt>{{ __('Schedule') }}</dt><dd>{{ $program->employment_type === 'part_time' ? __('Part time') : __('Full time') }}</dd></div>
          <div><dt>{{ __('Places remaining') }}</dt><dd>{{ __(':left of :slots', ['left' => Khmer::digits($left), 'slots' => Khmer::digits($program->slots)]) }}</dd></div>
          <div class="wide"><dt>{{ __('Period') }}</dt><dd>{{ Khmer::date($program->start_date) }} – {{ Khmer::date($program->end_date) }}</dd></div>
        </dl>
        @if($program->description)<p class="iis-offer-text">{{ \Illuminate\Support\Str::limit($program->description, 280) }}</p>@endif
        <div class="iis-offer-foot">
          <span class="sub {{ $days <= 7 ? 'iis-text-warning' : '' }}">{{ $days === 0 ? __('Applications close today') : trans_choice('Applications close in :count day|Applications close in :count days', $days, ['count' => Khmer::digits($days)]) }}</span>
          @if($application)
            <x-status :value="$application->status"/>
          @elseif($canApply)
            <form method="post" action="{{ route('opportunities.apply', $program) }}" data-confirm="{{ __('Apply to :program at :company? You cannot apply to the same program twice.', ['program' => $program->title, 'company' => $program->company?->name]) }}">
              @csrf
              <button class="iis-btn iis-btn-sm" aria-describedby="program-{{ $program->id }}">{{ __('Apply') }}</button>
            </form>
          @endif
        </div>
      </li>
    @endforeach
  </ul>
@endif
</x-app-layout>
