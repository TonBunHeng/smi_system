@extends('layouts.app')
@use('App\Support\Khmer')
@php
  $me = auth()->user();
  $tz = config('iis.timezone');
  $active = $placements->filter->isActive();
  $time = fn ($at) => $at ? Khmer::digits($at->timezone($tz)->format('H:i')) : '—';
@endphp
@section('title', __('Attendance'))
@section('page-head')
<x-page-header :title="$me->isStudent() ? __('Attendance') : __('Attendance Management')" :subtitle="__('Times are shown in Phnom Penh time.')">
  @if($canAdd && $active->isNotEmpty())
    <x-slot:actions><button type="button" class="iis-btn" data-dialog="add-attendance"><x-icon name="plus" :size="16"/> {{ __('Add attendance record') }}</button></x-slot:actions>
  @endif
</x-page-header>
@endsection
@section('content')
@if($active->isNotEmpty() && ! $me->isAdministrator())
  <div class="iis-grid" style="--cols: {{ min(3, $active->count()) }}">
    @foreach($active as $p)
      <x-card>
        <strong>{{ $me->isStudent() ? $p->program->title : $p->intern->name }}</strong>
        <span class="iis-help d-block mb-2">{{ $me->isStudent() ? $p->program->company->name : $p->program->title }}</span>
        @if($me->isStudent())
          @if($access['create'])
            <form action="{{ route('attendance.punch', $p) }}" method="post">@csrf
              <button class="iis-btn" name="action" value="{{ $p->attendance->isEmpty() ? 'in' : 'out' }}"><x-icon name="clock" :size="16"/> {{ $p->attendance->isEmpty() ? __('Check in') : __('Check out') }}</button>
            </form>
          @endif
        @elseif($access['create'])
          <a class="iis-btn iis-btn-secondary" href="{{ route('attendance.code', $p) }}">{{ __('Show QR code') }}</a>
        @endif
      </x-card>
    @endforeach
  </div>
@endif

@unless($me->isStudent())
<div class="iis-stats">
  <x-stat :label="__('Records')" :value="Khmer::digits($stats['records'])"/>
  <x-stat :label="__('Hours')" :value="Khmer::digits($stats['hours'])" tone="info"/>
  <x-stat :label="__('Not checked out')" :value="Khmer::digits($stats['open'])" :tone="$stats['open'] ? 'warning' : null" :href="route('attendance.index', ['open' => 1])"/>
</div>
@endunless

<x-card flush>
  <x-slot:filters>
    <form method="get" action="{{ route('attendance.index') }}" class="iis-filter">
      @unless($me->isStudent())
        <div class="iis-field iis-search">
          <label for="filter-q">{{ __('Search') }}</label>
          <input class="iis-input" type="search" id="filter-q" name="q" value="{{ request('q') }}" placeholder="{{ __('Student name or ID') }}">
        </div>
      @endunless
      <div class="iis-field"><label for="filter-from">{{ __('From') }}</label><input class="iis-input" type="date" id="filter-from" name="from" value="{{ request('from') }}"></div>
      <div class="iis-field"><label for="filter-to">{{ __('Until') }}</label><input class="iis-input" type="date" id="filter-to" name="to" value="{{ request('to') }}"></div>
      @if($placements->count() > 1)
        <div class="iis-field">
          <label for="filter-placement">{{ __('Placement') }}</label>
          <select class="iis-select" id="filter-placement" name="placement">
            <option value="">{{ __('All placements') }}</option>
            @foreach($placements as $p)<option value="{{ $p->id }}" @selected(request('placement') == $p->id)>{{ $me->isStudent() ? $p->program->title : $p->intern->name.' · '.$p->program->title }}</option>@endforeach
          </select>
        </div>
      @endif
      <div class="iis-field iis-check"><input type="checkbox" id="filter-open" name="open" value="1" @checked(request('open'))><label for="filter-open">{{ __('Not checked out') }}</label></div>
      <button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button>
      @if(count(request()->except('page')))<a class="iis-btn iis-btn-link" href="{{ route('attendance.index') }}">{{ __('Reset') }}</a>@endif
    </form>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        @unless($me->isStudent())<th scope="col">{{ __('Student') }}</th>@endunless
        <th scope="col">{{ __('Date') }}</th><th scope="col">{{ __('Check in') }}</th><th scope="col">{{ __('Check out') }}</th>
        <th scope="col" class="num">{{ __('Hours') }}</th><th scope="col">{{ __('Method') }}</th>
        @if($canCorrect)<th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>@endif
      </tr></thead>
      <tbody>
      @forelse($history as $row)
        @php($p = $row->registration)
        <tr>
          @unless($me->isStudent())<td data-label="{{ __('Student') }}">{{ $p->intern->name }}<span class="sub">{{ $p->program->title }}</span></td>@endunless
          <td data-label="{{ __('Date') }}">{{ Khmer::date($row->work_date) }}</td>
          <td data-label="{{ __('Check in') }}">{{ $time($row->checked_in) }}</td>
          <td data-label="{{ __('Check out') }}">@if($row->checked_out){{ $time($row->checked_out) }}@else<x-status value="pending" :label="__('Not checked out')"/>@endif</td>
          <td data-label="{{ __('Hours') }}" class="num">{{ $row->checked_out ? Khmer::digits($row->hours) : '—' }}</td>
          <td data-label="{{ __('Method') }}">
            {{ $row->method === 'qr' ? __('QR code') : __('Manual') }}
            @if($row->corrected_at)<span class="sub" title="{{ $row->note }}">{{ __('Corrected by :name', ['name' => $row->corrector?->name ?? '—']) }} · {{ Khmer::date($row->corrected_at) }}</span>@endif
          </td>
          @if($canCorrect)
            <td class="actions">
              @if($me->isAdministrator() || $p->isActive())
                <button type="button" class="iis-btn iis-btn-secondary iis-btn-sm" data-dialog="fix-{{ $row->id }}">{{ __('Correct') }}<span class="visually-hidden"> {{ $p->intern->name }} {{ $row->work_date }}</span></button>
                <dialog class="iis-dialog" id="fix-{{ $row->id }}" aria-labelledby="fix-{{ $row->id }}-title">
                  <form method="post" action="{{ route('attendance.update', $row) }}">
                    @csrf @method('PUT')
                    <h2 id="fix-{{ $row->id }}-title">{{ __('Correct attendance') }}</h2>
                    <div class="iis-dialog-body">
                      <p class="iis-help">{{ $p->intern->name }} · {{ Khmer::date($row->work_date) }}</p>
                      <div class="iis-grid">
                        <x-field :label="__('Check in')" for="in-{{ $row->id }}" name="check_in" required><input class="iis-input" type="time" id="in-{{ $row->id }}" name="check_in" value="{{ $row->checked_in->timezone($tz)->format('H:i') }}" required></x-field>
                        <x-field :label="__('Check out')" for="out-{{ $row->id }}" name="check_out"><input class="iis-input" type="time" id="out-{{ $row->id }}" name="check_out" value="{{ $row->checked_out?->timezone($tz)->format('H:i') }}"></x-field>
                      </div>
                      <x-field :label="__('Reason')" for="note-{{ $row->id }}" name="note" required><textarea class="iis-textarea" id="note-{{ $row->id }}" name="note" rows="2" maxlength="500" required></textarea></x-field>
                    </div>
                    <div class="iis-form-actions">
                      <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
                      <button type="submit" class="iis-btn">{{ __('Save correction') }}</button>
                    </div>
                  </form>
                </dialog>
              @endif
            </td>
          @endif
        </tr>
      @empty
        <tr><td colspan="7"><x-empty :title="__('No attendance records')" :message="__('Change the filters or the dates.')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($history->hasPages())
    <x-slot:footer>
      <span>{{ __('Showing :from–:to of :total', ['from' => $history->firstItem(), 'to' => $history->lastItem(), 'total' => $history->total()]) }}</span>
      {{ $history->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>

@if($canAdd && $active->isNotEmpty())
<dialog class="iis-dialog iis-dialog-wide" id="add-attendance" aria-labelledby="add-attendance-title" @if($errors->hasAny(['registration_id', 'work_date', 'check_in', 'check_out'])) data-open @endif>
  <form method="post" action="{{ route('attendance.store') }}">
    @csrf
    <h2 id="add-attendance-title">{{ __('Add attendance record') }}</h2>
    <div class="iis-dialog-body">
      <p class="iis-help">{{ __('For a shift that was not recorded. The reason is kept with the record.') }}</p>
      <x-field :label="__('Placement')" for="add-registration" name="registration_id" required>
        <select class="iis-select" id="add-registration" name="registration_id" required>
          <option value="">{{ __('Select student') }}</option>
          @foreach($active as $p)<option value="{{ $p->id }}" @selected(old('registration_id') == $p->id)>{{ $p->intern->name }} · {{ $p->program->title }}</option>@endforeach
        </select>
      </x-field>
      <x-field :label="__('Date')" for="add-date" name="work_date" required><input class="iis-input" type="date" id="add-date" name="work_date" value="{{ old('work_date') }}" max="{{ today($tz)->toDateString() }}" required></x-field>
      <div class="iis-grid">
        <x-field :label="__('Check in')" for="add-in" name="check_in" required><input class="iis-input" type="time" id="add-in" name="check_in" value="{{ old('check_in', '08:00') }}" required></x-field>
        <x-field :label="__('Check out')" for="add-out" name="check_out"><input class="iis-input" type="time" id="add-out" name="check_out" value="{{ old('check_out', '17:00') }}"></x-field>
      </div>
      <x-field :label="__('Reason')" for="add-note" name="note" required><textarea class="iis-textarea" id="add-note" name="note" rows="2" maxlength="500" required>{{ old('note') }}</textarea></x-field>
    </div>
    <div class="iis-form-actions">
      <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
      <button type="submit" class="iis-btn">{{ __('Save record') }}</button>
    </div>
  </form>
</dialog>
@endif
@endsection
