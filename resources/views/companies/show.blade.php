@extends('layouts.app') @section('title',__('Company details')) @section('mainclass','pg-show') @section('content')
@use('App\Support\Khmer')
<a class="back-btn" href="{{ route('companies.index') }}"><x-icon name="arrow-left" :size="20"/> {{ __('Back') }}</a>
<div class="grey-card show-card">
  <div class="show-head">
    <div class="avatar">@if($company->logo_url)<img src="{{ $company->logo_url }}" alt="" style="width:100%;height:100%;object-fit:cover">@endif</div>
    <div>
      <h3>{{ $company->name }}</h3>
      <div class="sub"><span>{{ $company->industry }}</span><span class="pill pill-{{ $company->status }}">{{ Khmer::status($company->status) }}</span></div>
    </div>
    @if($access['edit'])
    <div class="show-actions">
      <a class="btn-outline-blue" href="{{ route('companies.index',['edit'=>$company->id]) }}"><x-icon name="edit" :size="18"/> {{ __('Edit') }}</a>
      <form method="post" action="{{ route('companies.suspend',$company) }}">@csrf<button class="btn-outline-red"><x-icon name="lock" :size="18"/> {{ $company->status==='inactive' ? __('Resume partnership') : __('Suspend partnership') }}</button></form>
    </div>
    @endif
  </div>
  <div class="info-grid">
    <div><span class="lbl">{{ __('Contact') }}</span><span class="val">{{ $company->contact_name ?: '—' }}</span></div>
    <div><span class="lbl">{{ __('Phone') }}</span><span class="val">{{ $company->phone ?: '—' }}</span></div>
    <div><span class="lbl">{{ __('Email') }}</span><span class="val">{{ $company->email ?: '—' }}</span></div>
    <div><span class="lbl">{{ __('Address') }}</span><span class="val">{{ $company->address ?: '—' }}</span></div>
    <div><span class="lbl">{{ __('Partner since') }}</span><span class="val">{{ Khmer::date($company->created_at) }}</span></div>
    <div><span class="lbl">Intern {{ __('Maximum') }}</span><span class="val"><b>{{ $company->max_interns ?? '—' }}</b></span></div>
  </div>
</div>
<div class="stat3">
  <div class="box"><span>Intern {{ __('Working') }}</span><strong>{{ $working->count() }}</strong></div>
  <div class="box"><span>Intern {{ __('Completed') }}</span><strong>{{ $completed }}</strong></div>
  <div class="box"><span>{{ __('Success rate') }}</span><strong>{{ $rate }}</strong></div>
</div>
<div class="grey-card list-card">
  <h4>Intern {{ __('Current interns') }}</h4>
  @forelse($working as $r)
    <div class="work-row"><span class="n">{{ $loop->iteration }}</span><span class="nm">{{ $r->intern?->name }}</span><span class="pg">{{ $r->program?->title }}</span><span class="per">{{ Khmer::range($r->program?->start_date,$r->program?->end_date) }}</span></div>
  @empty
    <div class="py-3">—</div>
  @endforelse
</div>
@endsection
