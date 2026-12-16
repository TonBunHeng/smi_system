@use('App\Support\Khmer')
<x-app-layout :title="__('Academic Cohorts')">
<x-slot:header>
<x-page-header :title="__('Academic Cohorts')" :subtitle="__('A cohort is one group of a major in an academic year and semester. Students are enrolled in a cohort.')"/>
</x-slot:header>
<div class="iis-grid iis-grid-aside">
  <x-card :title="trans_choice(':count cohort|:count cohorts', $cohorts->total(), ['count' => Khmer::digits($cohorts->total())])" flush>
    <x-slot:filters>
      <form method="get" class="iis-filter">
        <div class="iis-field">
          <label for="filter-year">{{ __('Academic year') }}</label>
          <select class="iis-select" id="filter-year" name="year">
            <option value="">{{ __('All academic years') }}</option>
            @foreach($years as $year)<option value="{{ $year->id }}" @selected(request('year') == $year->id)>{{ $year->name }}</option>@endforeach
          </select>
        </div>
        <button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button>
      </form>
    </x-slot:filters>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Cohort') }}</th><th scope="col">{{ __('Academic year') }}</th><th scope="col" class="num">{{ __('Students') }}</th><th scope="col" class="num">{{ __('Placements') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
        @forelse($cohorts as $item)
          <tr>
            <td data-label="{{ __('Cohort') }}"><a href="{{ route('student-groups.show', $item) }}">{{ $item->major }} · {{ $item->batch }}</a><span class="sub">{{ $item->department }}</span></td>
            <td data-label="{{ __('Academic year') }}" class="text-nowrap">{{ $item->academic_year }}<span class="sub">{{ __('Semester') }} {{ Khmer::digits($item->semester) }}</span></td>
            <td data-label="{{ __('Students') }}" class="num">{{ Khmer::digits($item->students_count) }}</td>
            <td data-label="{{ __('Placements') }}" class="num">{{ Khmer::digits($item->registrations_count) }}</td>
            <td class="actions">
              @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('academics.edit', $item) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $item->label }}</span></a>@endif
              @if($access['delete'] && ! ($item->students_count + $item->registrations_count))
                <form method="post" action="{{ route('academics.destroy', $item) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $item->label]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}</button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5"><x-empty :message="__('Add academic years and majors, then create cohorts.')"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($cohorts->hasPages())
      <x-slot:footer><span>{{ Khmer::digits(__('Showing :from–:to of :total', ['from' => $cohorts->firstItem(), 'to' => $cohorts->lastItem(), 'total' => $cohorts->total()])) }}</span>{{ $cohorts->links('pagination::bootstrap-5') }}</x-slot:footer>
    @endif
  </x-card>
  @if($access['create'] && $years->isNotEmpty() && $majors->isNotEmpty())
  <form method="post" action="{{ route('academics.store') }}">
    @csrf
    <x-card :title="__('Add cohort')">
      @include('academic.forms.cohort', ['record' => $cohort])
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Add') }}</button></div>
    </x-card>
  </form>
  @endif
</div>
</x-app-layout>
