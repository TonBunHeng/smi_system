@use('App\Support\Khmer')
@php
  $name = $cohort->major ? $cohort->major.' · '.$cohort->batch : __('Group').' '.$cohort->batch;
  $details = implode(' · ', array_filter([
      $cohort->academic_year,
      $cohort->semester ? __('Semester').' '.Khmer::digits($cohort->semester) : null,
      $cohort->department,
  ]));
@endphp
<x-app-layout :title="$name">
<x-slot:header>
<x-page-header :title="$name" :subtitle="$details">
  <x-slot:actions><a class="iis-btn iis-btn-secondary" href="{{ route('student-groups.index', ['year' => $cohort->academic_year_id]) }}">{{ __('All groups') }}</a></x-slot:actions>
</x-page-header>
</x-slot:header>
<div class="iis-grid iis-grid-aside">
  <x-card :title="trans_choice(':count member|:count members', $members->count(), ['count' => Khmer::digits($members->count())])" flush>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Student ID') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
        @forelse($members as $student)
          <tr>
            <td data-label="{{ __('Name') }}"><a href="{{ route('users.show', $student) }}">{{ $student->name }}</a><span class="sub iis-break">{{ $student->email }}</span></td>
            <td data-label="{{ __('Student ID') }}" class="text-nowrap {{ $student->student_id ? '' : 'is-empty' }}">{{ $student->student_id ?: '—' }}</td>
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
        <fieldset class="iis-field" aria-describedby="students-help">
          <legend>{{ __('Students without a group') }}</legend>
          <div class="iis-picklist">
            @foreach($candidates as $student)
              <label class="iis-pick">
                <input type="checkbox" name="students[]" value="{{ $student->id }}" @checked(in_array($student->id, (array) old('students', [])))>
                <span>{{ $student->name }}<span class="sub">{{ implode(' · ', array_filter([$student->student_id, $student->major])) ?: $student->email }}</span></span>
              </label>
            @endforeach
          </div>
          <div class="iis-help" id="students-help">{{ __('Students of this major are listed first.') }}</div>
          @error('students')<div class="iis-error">{{ $message }}</div>@enderror
        </fieldset>
        <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Add to group') }}</button></div>
      @endif
    </x-card>
  </form>
  @endif
</div>
</x-app-layout>
