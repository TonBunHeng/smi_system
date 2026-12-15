@extends('layouts.app') @section('title',__('Programs')) @section('mainclass','pg-programs') @section('content')
@use('App\Support\Khmer')
<form class="prog-toolbar" method="get">
  <div class="sbox"><x-icon name="search" :size="16"/><input name="q" aria-label="{{ __('Search') }}" value="{{ request('q') }}" placeholder="{{ __('Search') }}..."></div>
  <select name="status" aria-label="{{ __('Status') }}" onchange="this.form.submit()"><option value="">{{ __('All statuses') }}</option>@foreach(['open','draft','closed'] as $k)<option value="{{ $k }}" @selected(request('status')===$k)>{{ Khmer::status($k) }}</option>@endforeach</select>
  @if($access['create'])
    <button type="button" class="add" id="openAddProgram"><x-icon name="plus" :size="14"/> {{ __('Add') }}</button>
  @endif
</form>
<div class="mcards c4">
  <div class="mcard"><span>{{ __('Open') }}</span><strong class="t-ok">{{ $stats['open'] }}</strong></div>
  <div class="mcard"><span>{{ __('Draft') }}</span><strong class="t-warn">{{ $stats['draft'] }}</strong></div>
  <div class="mcard"><span>{{ __('Closed') }}</span><strong>{{ $stats['closed'] }}</strong></div>
  <div class="mcard"><span>{{ __('Ending soon') }}</span><strong class="t-bad">{{ $stats['soon'] }}</strong></div>
</div>
<div class="program-table">
<div class="table-scroll" tabindex="0"><table class="ptable">
  <thead><tr><th style="width:26%">{{ __('Name') }}</th><th style="width:22%">{{ __('Company') }}</th><th style="width:15%">{{ __('Deadline') }}</th><th style="width:22%">{{ __('Applications') }}</th><th style="width:15%">{{ __('Status') }}</th></tr></thead>
  <tbody>
  @forelse($programs as $p)
    @php $end=\Carbon\Carbon::parse($p->end_date); $soon=$p->status==='open' && $end->between(today(),today()->addDays(7)->endOfDay()); $pct=$p->slots>0?min(100,round($p->registrations_count/$p->slots*100)):0; @endphp
    <tr><td class="t"><a href="{{ route('programs.show',$p) }}">{{ $p->title }}</a></td><td>{{ \Illuminate\Support\Str::limit($p->company?->name,18) }}</td><td data-label="{{ __('Deadline') }}" class="{{ $soon?'t-bad':'' }}">{{ $end->format('d/m/Y') }}</td>
      <td class="app-count"><div class="prog"><i style="width:{{ $pct }}%"></i></div><small class="muted"><span class="mobile-label">{{ __('Applications') }} </span>{{ $p->registrations_count }} / {{ $p->slots }}</small></td>
      <td><span class="pill pill-{{ $p->status }}">{{ Khmer::status($p->status) }}</span></td></tr>
  @empty
    <tr><td colspan="5" class="text-center py-4">—</td></tr>
  @endforelse
  </tbody>
</table></div>
<div class="pfoot">
  <span>{{ __('Total') }} {{ Khmer::digits($programs->total()) }} {{ __('Program') }}</span>
  <div class="pager">
    @if($programs->onFirstPage())<span><x-icon name="chevron-left" :size="14"/></span>@else<a href="{{ $programs->previousPageUrl() }}"><x-icon name="chevron-left" :size="14"/></a>@endif
    @foreach(range(1,$programs->lastPage()) as $pg)<a class="{{ $pg===$programs->currentPage()?'on':'' }}" href="{{ $programs->url($pg) }}">{{ $pg }}</a>@endforeach
    @if($programs->hasMorePages())<a href="{{ $programs->nextPageUrl() }}"><x-icon name="chevron-right" :size="14"/></a>@else<span><x-icon name="chevron-right" :size="14"/></span>@endif
  </div>
</div>

</div>
<div class="modal fade si-modal" id="programModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="{{ route('programs.store') }}">
      @csrf
      <div class="modal-body">
        <button type="button" class="modal-dismiss" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"><x-icon name="close"/></button>
        <h5 class="si-title">{{ __('Add program') }}</h5>
        <label class="si-label" for="program-title">{{ __('Program name') }} *</label><input class="si-input" id="program-title" name="title" value="{{ old('title') }}" required>
        <label class="si-label" for="program-company_id">{{ __('Company') }} *</label>
        <select class="si-input si-select" id="program-company_id" name="company_id" required><option value="">– {{ __('Select company') }} –</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(old('company_id')==$c->id)>{{ $c->name }}</option>@endforeach</select>
        <div class="si-row"><div><label class="si-label" for="program-department">{{ __('Department') }}</label><input class="si-input" id="program-department" name="department" value="{{ old('department') }}"></div><div><label class="si-label" for="program-slots">{{ __('Slots') }} *</label><input class="si-input" type="number" min="1" id="program-slots" name="slots" value="{{ old('slots',1) }}" required></div></div>
        <div class="si-row"><div><label class="si-label" for="program-start_date">{{ __('Start date') }} *</label><input class="si-input" type="date" id="program-start_date" name="start_date" value="{{ old('start_date') }}" required></div><div><label class="si-label" for="program-end_date">{{ __('Deadline') }} *</label><input class="si-input" type="date" id="program-end_date" name="end_date" value="{{ old('end_date') }}" required></div></div>
        <label class="si-label" for="program-employment_type">{{ __('Schedule') }}</label>
        <select class="si-input si-select" id="program-employment_type" name="employment_type"><option value="full_time">Full-Time</option><option value="part_time">Part-Time</option></select>
        <label class="si-label" for="program-status">{{ __('Status') }}</label>
        <select class="si-input si-select" id="program-status" name="status">@foreach(['draft','open','closed'] as $k)<option value="{{ $k }}" @selected(old('status','draft')===$k)>{{ Khmer::status($k) }}</option>@endforeach</select>
        <div class="si-actions"><button type="button" class="btn si-btn-cancel" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button type="submit" class="btn si-btn-primary">{{ __('Add') }}</button></div>
      </div>
    </form>
  </div>
</div>
@endsection
@push('scripts')
<script>
  const pm = new bootstrap.Modal(document.getElementById('programModal'));
  document.getElementById('openAddProgram')?.addEventListener('click', () => pm.show());
  @if($errors->any() && old('title') !== null) pm.show(); @endif
</script>
@endpush
