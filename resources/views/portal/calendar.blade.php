@extends('layouts.app')
@section('title',__('Calendar'))
@section('content')
@if(auth()->user()->role!=='intern')
<details class="box record" @if($errors->any()) open @endif>
  <summary>{{ __('Schedule a meeting or deadline') }}</summary>
  <form class="entry" method="post" action="{{ route('calendar.store') }}">
    @csrf @include('portal.selector')
    <label>{{ __('Type') }}<select name="kind"><option value="meeting">{{ __('Meeting') }}</option><option value="deadline">{{ __('Report deadline') }}</option></select></label>
    <label>{{ __('Title') }}<input name="title" required maxlength="150"></label>
    <label>{{ __('Topic or location') }}<input name="topic" maxlength="190"></label>
    <label>{{ __('Start') }}<input type="datetime-local" name="starts_at" required></label>
    <label>{{ __('End') }}<input type="datetime-local" name="ends_at"></label>
    <button class="btn-blue">{{ __('Save') }}</button>
  </form>
</details>
@endif
<section class="box">
  <div class="record-head calendar-head">
    <a class="btn-line" href="?month={{ $month->copy()->subMonth()->format('Y-m') }}" aria-label="{{ __('Previous') }}"><x-icon name="chevron-left"/></a>
    <strong>{{ $month->format('m / Y') }} · {{ __('Phnom Penh time') }}</strong>
    <a class="btn-line" href="?month={{ $month->copy()->addMonth()->format('Y-m') }}" aria-label="{{ __('Next') }}"><x-icon name="chevron-right"/></a>
  </div>
  <div class="month">
    @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day)<b>{{ __($day) }}</b>@endforeach
    @for($n=1;$n<=$month->daysInMonth;$n++)
    <a @if(isset($days[$n])||isset($deadlines[$n])) href="#day-{{ $n }}" @endif @class(['current'=>$month->copy()->day($n)->isToday()]) @if($n===1) style="grid-column-start:{{ $month->dayOfWeekIso }}" @endif>{{ $n }}</a>
    @endfor
  </div>
  @forelse($days->keys()->merge($deadlines->keys())->unique()->sort() as $day)
    <h3 id="day-{{ $day }}" class="day-title">{{ $month->copy()->day($day)->format('d/m/Y') }}</h3>
    @foreach($days[$day] ?? [] as $event)
      <div class="ledger">
        <div><strong>{{ $event->title }} · {{ $event->registration->intern->name }}</strong>
        <p class="muted">{{ $event->kind==='meeting'?__('Meeting'):__('Report deadline') }} · {{ $event->topic }}</p></div>
        <span>{{ $event->starts_at->timezone(config('iis.timezone'))->format('H:i') }} {{ $event->ends_at?' – '.$event->ends_at->timezone(config('iis.timezone'))->format('H:i'):'' }}</span>
        @if(auth()->user()->role!=='intern' && $event->registration->status==='approved')
        <form action="{{ route('calendar.destroy',$event) }}" method="post" data-confirm="{{ __('Delete this item?') }}">@csrf @method('DELETE')<button class="btn-danger-line">{{ __('Cancel event') }}</button></form>
        @endif
      </div>
    @endforeach
    @foreach($deadlines[$day] ?? [] as $p)<div class="ledger">{{ __('Program ends') }} · {{ $p->program->title }}</div>@endforeach
  @empty <p class="muted">{{ __('No scheduled events.') }}</p> @endforelse
</section>
@endsection
