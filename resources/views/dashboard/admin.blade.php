@use('App\Support\Khmer')
@use('App\Support\Status')
<x-app-layout :title="__('Overview')">
<x-slot:header>
<x-page-header :title="__('Overview')" :subtitle="Khmer::date(now())"/>
</x-slot:header>
@php
  $n = fn ($value) => Khmer::digits(number_format($value));
  $statusMax = max(1, $byStatus->max());
  $monthMax = max(1, $monthly->max('value'));
  $waiting = collect($tasks)->sum(fn ($task) => $task[1]);
@endphp
<div class="iis-stats iis-stats-6">
  @if($can['users'])<x-stat :label="__('Active students')" :value="$n($stats['students'])" :href="route('users.index', ['role' => 'intern'])"/>@endif
  @if($can['registrations'])
  <x-stat :label="__('Running placements')" :value="$n($stats['active'])" :href="route('assignments.index')" tone="navy"/>
  <x-stat :label="__('Applications awaiting a decision')" :value="$n($stats['open'])" :href="route('registrations.applications')" tone="warning"/>
  <x-stat :label="__('Completed internships')" :value="$n($stats['completed'])" :href="route('assignments.index', ['status' => 'completed'])" tone="info"/>
  @endif
  @if($can['companies'])<x-stat :label="__('Partner companies')" :value="$n($stats['companies'])" :href="route('companies.index')"/>@endif
  @if($can['programs'])<x-stat :label="__('Programs open for applications')" :value="$n($stats['programs'])" :href="route('programs.index')"/>@endif
</div>

<div class="iis-grid iis-grid-aside">
  <div class="iis-stack">
    <x-card :title="__('Waiting for action')" flush>
      @if($waiting)
        <ul class="iis-tasks">
          @foreach($tasks as [$label, $count, $url, $tone])
            @if($count)<li><a href="{{ $url }}"><span>{{ $label }}</span><strong class="iis-badge iis-count tone-{{ $tone }}">{{ $n($count) }}</strong></a></li>@endif
          @endforeach
        </ul>
      @else
        <x-empty :title="__('Nothing is waiting')" :message="__('New applications, reports and documents will appear here.')"/>
      @endif
    </x-card>

    @if($can['registrations'])
    <x-card :title="__('Placements needing attention')" flush>
      <x-slot:actions><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('progress.index') }}">{{ __('Internship Monitoring') }}</a></x-slot:actions>
      @if($attention->isEmpty())
        <x-empty :title="__('All running placements are on track')"/>
      @else
        <div class="iis-table-wrap">
          <table class="iis-table stack">
            <thead><tr><th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Issues') }}</th></tr></thead>
            <tbody>
            @foreach($attention as $p)
              <tr>
                <td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $p) }}">{{ $p->intern->name }}</a><span class="sub">{{ $p->supervisor?->name ?? __('No supervisor') }}</span></td>
                <td data-label="{{ __('Program') }}">{{ $p->program->title }}<span class="sub">{{ $p->program->company?->name }}</span></td>
                <td data-label="{{ __('Issues') }}"><ul class="iis-issues">@foreach($p->issues as $issue)<li>{{ $issue }}</li>@endforeach</ul></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </x-card>

    <x-card :title="__('Latest applications')" flush>
      <x-slot:actions><a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('registrations.applications') }}">{{ __('Internship Applications') }}</a></x-slot:actions>
      @if($recent->isEmpty())
        <x-empty :title="__('No applications yet')"/>
      @else
        <div class="iis-table-wrap">
          <table class="iis-table stack">
            <thead><tr><th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Applied on') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
            <tbody>
            @foreach($recent as $r)
              <tr>
                <td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $r) }}">{{ $r->intern?->name }}</a></td>
                <td data-label="{{ __('Program') }}">{{ $r->program?->title }}</td>
                <td data-label="{{ __('Applied on') }}" class="text-nowrap">{{ Khmer::date($r->applied_at ?? $r->created_at) }}</td>
                <td data-label="{{ __('Status') }}"><x-status :value="$r->status"/></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </x-card>
    @endif
  </div>

  <div class="iis-stack">
    @if($can['registrations'])
    <x-card :title="__('Internships by status')">
      <ul class="iis-bars">
        @foreach($byStatus as $key => $count)
          <li><span>{{ Status::label($key) }}</span><span class="iis-progress" aria-hidden="true"><span style="width: {{ round($count / $statusMax * 100) }}%"></span></span><span class="num">{{ $n($count) }}</span></li>
        @endforeach
      </ul>
    </x-card>
    <x-card :title="__('Applications per month')">
      <ul class="iis-bars">
        @foreach($monthly as $month)
          <li><span>{{ $month['label'] }}</span><span class="iis-progress" aria-hidden="true"><span style="width: {{ round($month['value'] / $monthMax * 100) }}%"></span></span><span class="num">{{ $n($month['value']) }}</span></li>
        @endforeach
      </ul>
    </x-card>
    @endif
    @if($can['programs'])
    <x-card :title="__('Programs ending within 30 days')" flush>
      @if($deadlines->isEmpty())
        <x-empty :title="__('No program ends in the next 30 days')"/>
      @else
        <ul class="iis-list">
          @foreach($deadlines as $program)
            <li><a href="{{ route('programs.show', $program) }}">{{ $program->title }}</a><span class="sub">{{ $program->company?->name }} · {{ trans_choice(':count student|:count students', $program->placed_count, ['count' => $n($program->placed_count)]) }}</span><time class="sub">{{ Khmer::date($program->end_date) }}</time></li>
          @endforeach
        </ul>
      @endif
    </x-card>
    @endif
  </div>
</div>
</x-app-layout>
