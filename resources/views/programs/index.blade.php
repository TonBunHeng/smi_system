@extends('layouts.app') @section('title','កម្មវិធីកម្មសិក្សា') @section('mainclass','pg-programs') @section('content')
@use('App\Support\Khmer')
<form class="prog-toolbar" method="get">
  <div class="sbox"><x-icon name="search" :size="16"/><input name="q" value="{{ request('q') }}" placeholder="ស្វែងរក..."></div>
  <select name="status" onchange="this.form.submit()"><option value="">គ្រប់ស្ថានភាព</option>@foreach(['open','draft','closed'] as $k)<option value="{{ $k }}" @selected(request('status')===$k)>{{ Khmer::status($k) }}</option>@endforeach</select>
  <button type="button" class="add" id="openAddProgram"><x-icon name="plus" :size="14"/> បន្ថែម</button>
</form>
<div class="mcards c4">
  <div class="mcard"><span>កំពុងបើក</span><strong class="t-ok">{{ $stats['open'] }}</strong></div>
  <div class="mcard"><span>សេចក្តីព្រាង</span><strong class="t-warn">{{ $stats['draft'] }}</strong></div>
  <div class="mcard"><span>បានបិទ</span><strong>{{ $stats['closed'] }}</strong></div>
  <div class="mcard"><span>ជិតផុតកំណត់</span><strong class="t-bad">{{ $stats['soon'] }}</strong></div>
</div>
<table class="ptable">
  <thead><tr><th style="width:26%">ឈ្មោះ</th><th style="width:22%">ក្រុមហ៊ុន</th><th style="width:15%">ផុតកំណត់</th><th style="width:22%">ដាក់ពាក្យ</th><th style="width:15%">ស្ថានភាព</th></tr></thead>
  <tbody>
  @forelse($programs as $p)
    @php $end=\Carbon\Carbon::parse($p->end_date); $soon=$p->status==='open' && $end->between(today(),today()->addDays(7)->endOfDay()); $pct=$p->slots>0?min(100,round($p->registrations_count/$p->slots*100)):0; @endphp
    <tr><td class="t">{{ $p->title }}</td><td>{{ \Illuminate\Support\Str::limit($p->company?->name,18) }}</td><td class="{{ $soon?'t-bad':'' }}">{{ $end->format('d/m/Y') }}</td>
      <td><div class="prog"><i style="width:{{ $pct }}%"></i></div><small class="muted">{{ $p->registrations_count }} / {{ $p->slots }}</small></td>
      <td><span class="pill pill-{{ $p->status }}">{{ Khmer::status($p->status) }}</span></td></tr>
  @empty
    <tr><td colspan="5" class="text-center py-4">—</td></tr>
  @endforelse
  </tbody>
</table>
<div class="pfoot">
  <span>សរុប {{ Khmer::digits($programs->total()) }} កម្មវិធី</span>
  <div class="pager">
    @if($programs->onFirstPage())<span><x-icon name="chevron-left" :size="14"/></span>@else<a href="{{ $programs->previousPageUrl() }}"><x-icon name="chevron-left" :size="14"/></a>@endif
    @foreach(range(1,$programs->lastPage()) as $pg)<a class="{{ $pg===$programs->currentPage()?'on':'' }}" href="{{ $programs->url($pg) }}">{{ $pg }}</a>@endforeach
    @if($programs->hasMorePages())<a href="{{ $programs->nextPageUrl() }}"><x-icon name="chevron-right" :size="14"/></a>@else<span><x-icon name="chevron-right" :size="14"/></span>@endif
  </div>
</div>

<div class="modal fade si-modal" id="programModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="{{ route('programs.store') }}">
      @csrf
      <div class="modal-body">
        <h5 class="si-title">បន្ថែមកម្មវិធីកម្មសិក្សាថ្មី</h5>
        <label class="si-label">ឈ្មោះកម្មវិធី *</label><input class="si-input" name="title" value="{{ old('title') }}" required>
        <label class="si-label">ក្រុមហ៊ុន *</label>
        <select class="si-input si-select" name="company_id" required><option value="">– ជ្រើសរើសក្រុមហ៊ុន –</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(old('company_id')==$c->id)>{{ $c->name }}</option>@endforeach</select>
        <div class="si-row"><div><label class="si-label">ផ្នែក</label><input class="si-input" name="department" value="{{ old('department') }}"></div><div><label class="si-label">ចំនួនកន្លែង *</label><input class="si-input" type="number" min="1" name="slots" value="{{ old('slots',1) }}" required></div></div>
        <div class="si-row"><div><label class="si-label">ថ្ងៃចាប់ផ្តើម *</label><input class="si-input" type="date" name="start_date" value="{{ old('start_date') }}" required></div><div><label class="si-label">ផុតកំណត់ *</label><input class="si-input" type="date" name="end_date" value="{{ old('end_date') }}" required></div></div>
        <label class="si-label">ប្រភេទការងារ</label>
        <select class="si-input si-select" name="employment_type"><option value="full_time">Full-Time</option><option value="part_time">Part-Time</option></select>
        <label class="si-label">ស្ថានភាព</label>
        <select class="si-input si-select" name="status">@foreach(['draft','open','closed'] as $k)<option value="{{ $k }}" @selected(old('status','draft')===$k)>{{ Khmer::status($k) }}</option>@endforeach</select>
        <div class="si-actions"><button type="button" class="btn si-btn-cancel" data-bs-dismiss="modal">បោះបង់</button><button type="submit" class="btn si-btn-primary">បន្ថែម</button></div>
      </div>
    </form>
  </div>
</div>
@endsection
@push('scripts')
<script>
  const pm = new bootstrap.Modal(document.getElementById('programModal'));
  document.getElementById('openAddProgram').onclick = () => pm.show();
  @if($errors->any() && old('title') !== null) pm.show(); @endif
</script>
@endpush
