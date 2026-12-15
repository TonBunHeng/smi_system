@extends('layouts.app')
@section('title',__('Academic cohorts'))
@section('content')
@foreach(collect([null])->concat($cohorts) as $group)
<details class="box record" @if(!$group) open @endif>
  <summary>{{ $group ? $group->label.' ('.$group->registrations_count.')' : __('Add cohort') }}</summary>
  <form method="post" class="entry" action="{{ $group ? route('academics.update',$group) : route('academics.store') }}">
    @csrf @if($group) @method('PUT') @endif
    @foreach(['academic_year'=>'Academic year','semester'=>'Semester','department'=>'Department','major'=>'Major','batch'=>'Batch'] as $key=>$label)
      <label>{{ __($label) }}<input name="{{ $key }}" maxlength="90" value="{{ $group?->$key }}" required></label>
    @endforeach
    <button class="btn-blue">{{ __('Save') }}</button>
  </form>
  @if($group && !$group->registrations_count)
  <form method="post" action="{{ route('academics.destroy',$group) }}" class="mt-3" data-confirm="{{ __('Delete this item?') }}">@csrf @method('DELETE')<button class="btn-danger-line">{{ __('Delete') }}</button></form>
  @endif
</details>
@endforeach
@endsection
