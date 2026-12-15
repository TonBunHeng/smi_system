@use('App\Support\Khmer')
<x-app-layout :title="__('Majors')">
<x-slot:header>
<x-page-header :title="__('Majors')" :subtitle="__('Each major belongs to a department. Cohorts are created for a major.')"/>
</x-slot:header>
@php($filtered = request()->filled('department'))
<div class="iis-grid iis-grid-aside">
  <x-card :title="trans_choice(':count major|:count majors', $majors->count(), ['count' => Khmer::digits($majors->count())])" flush>
    <x-slot:filters>
      <form method="get" class="iis-filter">
        <div class="iis-field">
          <label for="filter-department">{{ __('Department') }}</label>
          <select class="iis-select" id="filter-department" name="department">
            <option value="">{{ __('All departments') }}</option>
            @foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>@endforeach
          </select>
        </div>
        <button class="iis-btn iis-btn-secondary" type="submit">{{ __('Apply') }}</button>
        @if($filtered)<a class="iis-btn iis-btn-link" href="{{ route('majors.index') }}">{{ __('Reset') }}</a>@endif
      </form>
    </x-slot:filters>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Name') }}</th>@unless($filtered)<th scope="col">{{ __('Department') }}</th>@endunless<th scope="col" class="num">{{ __('Cohorts') }}</th><th scope="col" class="num">{{ __('Students') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
        @forelse($majors as $item)
          <tr>
            <td data-label="{{ __('Name') }}">{{ $item->name }}@if($item->code)<span class="sub">{{ __('Code') }}: {{ $item->code }}</span>@endif</td>
            @unless($filtered)<td data-label="{{ __('Department') }}"><a href="{{ route('majors.index', ['department' => $item->department_id]) }}">{{ $item->department->name }}</a></td>@endunless
            <td data-label="{{ __('Cohorts') }}" class="num">{{ Khmer::digits($item->cohorts_count) }}</td>
            <td data-label="{{ __('Students') }}" class="num">{{ Khmer::digits($item->students_count) }}</td>
            <td class="actions">
              @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('majors.edit', $item) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $item->name }}</span></a>@endif
              @if($access['delete'] && ! ($item->cohorts_count + $item->students_count))
                <form method="post" action="{{ route('majors.destroy', $item) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $item->name]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}</button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="{{ $filtered ? 4 : 5 }}"><x-empty :message="$departments->isEmpty() ? __('Add a department first.') : __('Add the first major.')"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </x-card>
  @if($access['create'] && $departments->isNotEmpty())
  <form method="post" action="{{ route('majors.store') }}">
    @csrf
    <x-card :title="__('Add major')">
      @include('academic.forms.major', ['record' => $major])
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Add') }}</button></div>
    </x-card>
  </form>
  @endif
</div>
</x-app-layout>
