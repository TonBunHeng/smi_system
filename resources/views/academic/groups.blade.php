@use('App\Support\Khmer')
<x-app-layout :title="__('Student Groups')">
@if($ungrouped)
  <div class="iis-alert iis-alert-info">{{ trans_choice(':count student is not in a group yet.|:count students are not in a group yet.', $ungrouped, ['count' => $ungrouped]) }}</div>
@endif
<x-card :title="__('Groups')" flush>
  <x-slot:filters>
    <form method="get" class="iis-filter">
      <div class="iis-field">
        <label for="filter-year">{{ __('Academic year') }}</label>
        <select class="iis-select" id="filter-year" name="year">
          @foreach($years as $item)<option value="{{ $item->id }}" @selected($year == $item->id)>{{ $item->name }}</option>@endforeach
        </select>
      </div>
      <button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button>
    </form>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr><th scope="col">{{ __('Group') }}</th><th scope="col">{{ __('Major') }}</th><th scope="col">{{ __('Semester') }}</th><th scope="col" class="num">{{ __('Students') }}</th></tr></thead>
      <tbody>
      @forelse($groups as $group)
        <tr>
          <td data-label="{{ __('Group') }}"><a href="{{ route('student-groups.show', $group) }}">{{ $group->batch }}</a></td>
          <td data-label="{{ __('Major') }}">{{ $group->major }}<span class="sub">{{ $group->department }}</span></td>
          <td data-label="{{ __('Semester') }}">{{ $group->semester }}</td>
          <td data-label="{{ __('Students') }}" class="num">{{ Khmer::digits($group->students_count) }}</td>
        </tr>
      @empty
        <tr><td colspan="4"><x-empty :message="__('Create cohorts for this academic year first.')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</x-card>
</x-app-layout>
