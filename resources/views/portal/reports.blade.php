@extends('layouts.app')
@section('title',__('Reports'))
@section('content')
@if(auth()->user()->role==='intern' && $access['create'])
<form class="entry box record" method="post" action="{{ route('submissions.store') }}">
@csrf @include('portal.selector')
<label>{{ __('Report type') }}<select name="type"><option value="weekly">{{ __('Weekly report') }}</option><option value="final">{{ __('Final report') }}</option></select></label>
<label class="wide">{{ __('Report') }}<textarea name="notes" maxlength="5000" required>{{ old('notes') }}</textarea></label>
<button class="btn-blue">{{ __('Submit report') }}</button>
</form>
@endif
@forelse($reports as $report)
<section class="box record">
  <div class="record-head"><strong>{{ $report->registration->label }}</strong><span class="tag tag-{{ $report->status }}">{{ __($report->status) }}</span></div>
  <p class="muted">{{ $report->type==='final'?__('Final report'):__('Weekly report').' '.$report->week_number }} · {{ $report->submitted_at?->format('Y-m-d') }}</p>
  <p class="notes">{{ $report->notes }}</p>
  @if($report->feedback)<p>{{ __('Feedback') }} · {{ $report->feedback }}</p>@endif
  @if(auth()->user()->role==='supervisor' && $access['edit'] && $report->status==='pending' && $report->registration->status==='approved')
  <form method="post" class="entry" action="{{ route('submissions.review',$report) }}">
    @csrf <label>{{ __('Feedback') }}<input name="feedback" maxlength="2000"></label>
    <div class="record-actions"><button name="status" value="approved" class="btn-blue">{{ __('Approve') }}</button>
    <button name="status" value="rejected" class="btn-danger-line">{{ __('Reject') }}</button></div>
  </form>
  @endif
</section>
@empty <div class="empty-state">{{ __('No data.') }}</div> @endforelse
{{ $reports->links('pagination::bootstrap-5') }}
@endsection
