@extends('layouts.app')
@section('title', $cohort->label)
@section('page-head')
<x-page-header :title="__('Group').' '.$cohort->batch" :subtitle="$cohort->label"/>
@endsection
@section('content')
<div class="iis-grid iis-grid-aside">
  <x-card :title="trans_choice(':count member|:count members', $members->count(), ['count' => $members->count()])" flush>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Student ID') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
        @forelse($members as $student)
          <tr>
            <td data-label="{{ __('Name') }}"><a href="{{ route('users.show', $student) }}">{{ $student->name }}</a><span class="sub">{{ $student->email }}</span></td>
            <td data-label="{{ __('Student ID') }}">{{ $student->student_id ?: '—' }}</td>
            <td data-label="{{ __('Status') }}"><x-status :value="$student->status"/></td>
            <td class="actions">
              @if($access['edit'])
                <form method="post" action="{{ route('student-groups.remove', [$cohort, $student]) }}" data-confirm="{{ __('Remove :name from this group?', ['name' => $student->name]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Remove') }}<span class="visually-hidden"> {{ $student->name }}</span></button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="4"><x-empty :title="__('No students in this group')"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </x-card>
  @if($access['edit'])
  <form method="post" action="{{ route('student-groups.add', $cohort) }}">
    @csrf
    <x-card :title="__('Add students')">
      @if($candidates->isEmpty())
        <p class="iis-help">{{ __('Every student already belongs to a group.') }}</p>
      @else
        <x-field :label="__('Students without a group')" for="students" name="students" :help="__('Hold Ctrl (Cmd on Mac) to select several. Students of this major are listed first.')">
          <select class="iis-select" id="students" name="students[]" multiple size="10" required>
            @foreach($candidates as $student)<option value="{{ $student->id }}">{{ $student->name }}{{ $student->student_id ? ' · '.$student->student_id : '' }}{{ $student->major ? ' · '.$student->major : '' }}</option>@endforeach
          </select>
        </x-field>
        <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Add to group') }}</button></div>
      @endif
    </x-card>
  </form>
  @endif
</div>
@endsection
