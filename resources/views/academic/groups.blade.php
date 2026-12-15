@use('App\Support\Khmer')
<x-app-layout :title="__('Student Groups')">
<x-slot:header>
<x-page-header :title="__('Student Groups')" :subtitle="__('Each group is one cohort. Open a group to add or remove students.')"/>
</x-slot:header>
@if($ungrouped)
  <div class="iis-alert iis-alert-info" role="status">{{ trans_choice(':count student is not in a group yet.|:count students are not in a group yet.', $ungrouped, ['count' => Khmer::digits($ungrouped)]) }}</div>
@endif
<x-card :title="trans_choice(':count group|:count groups', $groups->count(), ['count' => Khmer::digits($groups->count())])" flush>
  <x-slot:filters>
    <form method="get" class="iis-filter">
      <div class="iis-field">
        <label for="filter-year">{{ __('Academic year') }}</label>
        <select class="iis-select" id="filter-year" name="year">
          @foreach($years as $item)<option value="{{ $item->id }}" @selected($year == $item->id)>{{ $item->name }}{{ $item->is_current ? ' ('.__('Current').')' : '' }}</option>@endforeach
        </select>
      </div>
      <button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button>
    </form>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr><th scope="col">{{ __('Group') }}</th><th scope="col">{{ __('Semester') }}</th><th scope="col" class="num">{{ __('Students') }}</th></tr></thead>
      <tbody>
      @forelse($groups as $group)
        <tr>
          <td data-label="{{ __('Group') }}"><a href="{{ route('student-groups.show', $group) }}">{{ $group->major }} · {{ $group->batch }}</a><span class="sub">{{ $group->department }}</span></td>
          <td data-label="{{ __('Semester') }}">{{ Khmer::digits($group->semester) }}</td>
          <td data-label="{{ __('Students') }}" class="num">{{ Khmer::digits($group->students_count) }}</td>
        </tr>
      @empty
        <tr><td colspan="3"><x-empty :message="__('Create cohorts for this academic year first.')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</x-card>
</x-app-layout>
