@use('App\Support\Khmer')
<x-app-layout :title="__('Supervisor Assignments')">
<x-slot:header>
<x-page-header :title="__('Supervisor Assignments')" :subtitle="__('Assign or change the supervisor of each running placement. Every change is kept in the history.')"/>
</x-slot:header>
@if($waiting)
  <div class="iis-alert iis-alert-warning" role="status">
    {{ trans_choice(':count placement is waiting for a supervisor.|:count placements are waiting for a supervisor.', $waiting, ['count' => Khmer::digits($waiting)]) }}
    @unless($unassigned)<a href="{{ route('supervisor-assignments.index', ['show' => 'unassigned']) }}">{{ __('Show them') }}</a>@endunless
  </div>
@endif
<div class="iis-grid iis-grid-aside">
  <x-card flush>
    <x-slot:filters>
      <form method="get" action="{{ route('supervisor-assignments.index') }}" class="iis-filter">
        <div class="iis-field">
          <label for="filter-supervisor">{{ __('Supervisor') }}</label>
          <select class="iis-select" id="filter-supervisor" name="supervisor">
            <option value="">{{ __('All supervisors') }}</option>
            @foreach($supervisors as $person)<option value="{{ $person->id }}" @selected($supervisor === $person->id)>{{ $person->name }}</option>@endforeach
          </select>
        </div>
        <div class="iis-field">
          <label for="filter-show">{{ __('Show') }}</label>
          <select class="iis-select" id="filter-show" name="show">
            <option value="">{{ __('All running placements') }}</option>
            <option value="unassigned" @selected($unassigned)>{{ __('Without a supervisor') }}</option>
          </select>
        </div>
        <button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button>
        @if($unassigned || $supervisor)<a class="iis-btn iis-btn-link" href="{{ route('supervisor-assignments.index') }}">{{ __('Reset') }}</a>@endif
      </form>
    </x-slot:filters>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Supervisor') }}</th></tr></thead>
        <tbody>
        @forelse($placements as $p)
          <tr>
            <td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $p) }}">{{ $p->intern->name }}</a><span class="sub text-nowrap">{{ $p->intern->student_id ?: $p->intern->email }}</span></td>
            <td data-label="{{ __('Program') }}">{{ $p->program->title }}<span class="sub">{{ $p->program->company->name }}</span></td>
            <td data-label="{{ __('Status') }}"><x-status :value="$p->status"/></td>
            <td data-label="{{ __('Supervisor') }}">
              @if($access['edit'])
                <form method="post" action="{{ route('supervisor-assignments.store') }}" class="iis-inline-form">
                  @csrf
                  <input type="hidden" name="registration_id" value="{{ $p->id }}">
                  <label class="visually-hidden" for="sup-{{ $p->id }}">{{ __('Supervisor for :name', ['name' => $p->intern->name]) }}</label>
                  <select class="iis-select" id="sup-{{ $p->id }}" name="supervisor_id" required>
                    <option value="">{{ __('Select supervisor') }}</option>
                    @foreach($supervisors as $person)<option value="{{ $person->id }}" @selected($p->supervisor_id === $person->id)>{{ $person->name }} ({{ Khmer::digits($person->load) }})</option>@endforeach
                  </select>
                  <button class="iis-btn iis-btn-secondary iis-btn-sm" type="submit">{{ __('Save') }}<span class="visually-hidden"> {{ $p->intern->name }}</span></button>
                </form>
              @else
                {{ $p->supervisor?->name ?? __('Not assigned') }}
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="4"><x-empty :title="__('No running placements')"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($placements->hasPages())
      <x-slot:footer>
        <span>{{ Khmer::digits(__('Showing :from–:to of :total', ['from' => $placements->firstItem(), 'to' => $placements->lastItem(), 'total' => $placements->total()])) }}</span>
        {{ $placements->links('pagination::bootstrap-5') }}
      </x-slot:footer>
    @endif
  </x-card>

  <div class="iis-stack">
    <x-card :title="__('Supervisor workload')" flush>
      <div class="iis-table-wrap">
        <table class="iis-table">
          <thead><tr><th scope="col">{{ __('Supervisor') }}</th><th scope="col" class="num">{{ __('Running placements') }}</th></tr></thead>
          <tbody>
          @forelse($supervisors as $person)
            <tr><td><a href="{{ route('supervisor-assignments.index', ['supervisor' => $person->id]) }}">{{ $person->name }}</a></td><td class="num">{{ Khmer::digits($person->load) }}</td></tr>
          @empty
            <tr><td colspan="2"><x-empty :title="__('No active supervisors')"/></td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </x-card>
    <x-card :title="__('Recent changes')">
      <ol class="iis-steps">
        @forelse($history as $row)
          <li class="done">
            <strong>{{ $row->supervisor?->name }}</strong> → {{ $row->registration?->intern?->name }}
            <span class="sub">{{ $row->registration?->program?->title }}</span>
            <span class="sub">{{ Khmer::datetime($row->assigned_at) }}@if($row->assigner) · {{ $row->assigner->name }}@endif @if($row->ended_at) · {{ __('Ended') }} {{ Khmer::date($row->ended_at) }}@endif</span>
          </li>
        @empty
          <li>{{ __('No changes yet.') }}</li>
        @endforelse
      </ol>
    </x-card>
  </div>
</div>
</x-app-layout>
