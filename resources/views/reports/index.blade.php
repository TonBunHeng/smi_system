@extends('layouts.app') @section('title',__('Reports')) @section('mainclass','pg-mod') @section('content')
@use('App\Support\Khmer')
@php $max=max(1,$chart->max('value')); $statusLbl=['pending'=>__('Pending'),'approved'=>__('Approved'),'rejected'=>__('Rejected')]; @endphp
<form class="mod-toolbar" method="get">
  <select aria-label="{{ __('Period') }}" name="period" onchange="this.form.submit()">
    @foreach(['month'=>__('This month'),'last'=>__('Last month'),'year'=>__('This year'),'all'=>__('All')] as $k=>$v)<option value="{{ $k }}" @selected(request('period','month')===$k)>{{ $v }}</option>@endforeach
  </select>
  <select aria-label="{{ __('Company') }}" name="company" onchange="this.form.submit()"><option value="">{{ __('All companies') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(request('company')==$c->id)>{{ $c->name }}</option>@endforeach</select>
  <div class="ms-auto d-flex gap-2">
    <button type="button" class="btn-line" onclick="window.print()"><x-icon name="file" :size="16"/> PDF</button>
    <a class="btn-line" href="{{ route('reports.export',request()->query()) }}"><x-icon name="download" :size="16"/> Excel</a>
  </div>
</form>
<div class="mcards c3">
  <div class="mcard"><span>{{ __('Submitted reports') }}</span><strong>{{ $stats['total'] }}</strong></div>
  <div class="mcard"><span>{{ __('Awaiting review') }}</span><strong class="t-warn">{{ $stats['pending'] }}</strong></div>
  <div class="mcard"><span>{{ __('Completion rate') }}</span><strong class="t-ok">{{ $stats['rate'] }}</strong></div>
</div>
<div class="box mb-3">
  <h2>{{ __('Reports over five months') }}</h2>
  <div class="mbars">@foreach($chart as $i=>$c)<div class="mbar-col"><div class="mbar-val">{{ $c['value'] }}</div><div class="mbar {{ $loop->last?'cur':'' }}" style="height:{{ max(3,$c['value']/$max*100) }}%"></div></div>@endforeach</div>
  <div class="mbar-labels">@foreach($chart as $c)<span>{{ $c['label'] }}</span>@endforeach</div>
</div>
<div class="box p-0">
@forelse($reports as $r)
  <div class="list-item">
    <x-icon name="file" :size="22"/>
    <div class="grow"><div>{{ $r->title }} · {{ $r->intern?->name }}</div><div class="sub">{{ $r->company?->name ?? '—' }} · {{ $r->submitted_at ? Khmer::since($r->submitted_at) : '—' }}</div></div>
    <span class="tag tag-{{ $r->status }}">{{ $statusLbl[$r->status] ?? $r->status }}</span>
    @if($access['edit'] && $r->status==='pending')
      <form method="post" action="{{ route('reports.reject',$r) }}">@csrf<button class="btn-line sm">{{ __('Reject') }}</button></form>
      <form method="post" action="{{ route('reports.approve',$r) }}">@csrf<button class="btn-blue-sm">{{ __('Approve') }}</button></form>
    @endif
    <button type="button" class="btn-line sm js-view" data-title="{{ $r->title }}" data-intern="{{ $r->intern?->name }}" data-company="{{ $r->company?->name }}" data-date="{{ $r->submitted_at ? Khmer::date($r->submitted_at) : '' }}" data-notes="{{ $r->notes }}" data-file="{{ $r->file ? asset('storage/'.$r->file) : '' }}">{{ __('View') }}</button>
  </div>
@empty
  <div class="p-4 text-muted">—</div>
@endforelse
</div>
<div class="modal fade si-confirm" id="viewModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-body" style="text-align:left">
  <h5 class="si-confirm-title" id="vTitle" style="text-align:center"></h5>
  <p class="mb-1"><b id="vIntern"></b> · <span id="vCompany"></span></p><p class="text-muted small" id="vDate"></p>
  <p id="vNotes" style="white-space:pre-wrap"></p><a id="vFile" class="btn-line" target="_blank" hidden>{{ __('Download file') }}</a>
  <div class="si-confirm-actions mt-3"><button type="button" class="btn si-btn-cancel-blue" data-bs-dismiss="modal">{{ __('Close') }}</button></div>
</div></div></div></div>
@endsection
@push('scripts')
<script>
const vm=new bootstrap.Modal(document.getElementById('viewModal')),g=id=>document.getElementById(id);
document.querySelectorAll('.js-view').forEach(b=>b.onclick=()=>{g('vTitle').textContent=b.dataset.title;g('vIntern').textContent=b.dataset.intern;g('vCompany').textContent=b.dataset.company||'';g('vDate').textContent=b.dataset.date;g('vNotes').textContent=b.dataset.notes||'';g('vFile').hidden=!b.dataset.file;g('vFile').href=b.dataset.file||'#';vm.show();});
</script>
@endpush
