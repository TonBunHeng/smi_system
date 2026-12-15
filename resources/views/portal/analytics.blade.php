@extends('layouts.app')
@section('title',__('Analytics'))
@section('content')
<form class="mod-toolbar" method="get">
<select name="by" aria-label="{{ __('Compare') }}">@foreach(['company'=>'Company','department'=>'Department','academic_year'=>'Academic year'] as $key=>$label)<option value="{{ $key }}" @selected($key===$by)>{{ __($label) }}</option>@endforeach</select>
<select name="year" aria-label="{{ __('Academic year') }}"><option value="">{{ __('All years') }}</option>@foreach($years as $year)<option @selected(request('year')===$year)>{{ $year }}</option>@endforeach</select>
<button class="btn-blue">{{ __('Compare') }}</button>
</form>
<div class="mcards c3">
@foreach(['count'=>'Assignments','completed'=>'Completed','hours'=>'Hours'] as $key=>$label)
<div class="mcard"><span>{{ __($label) }}</span><strong>{{ number_format($groups->sum($key),$key==='hours'?1:0) }}</strong></div>
@endforeach
</div>
<section class="box">
<h2>{{ __('Completion rate') }}</h2>
@forelse($groups as $name=>$data)
  @php($rate=round(100*$data['completed']/$data['count']))
  <div class="ledger">
    <div class="grow"><strong>{{ $name }}</strong>
    <div class="prog mt-2"><i style="width:{{ $rate }}%"></i></div>
    <small>{{ $data['completed'] }} / {{ $data['count'] }} · {{ $rate }}%</small></div>
    <span>{{ $data['hours'] }} {{ __('hours') }}</span>
    <span>{{ __('Average grade') }} · {{ is_null($data['grade'])?'—':round($data['grade'],1).'/100' }}</span>
  </div>
@empty <p class="muted">{{ __('No data.') }}</p> @endforelse
</section>
@endsection
