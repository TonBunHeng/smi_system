@use('App\Support\Khmer')
<x-app-layout :title="__('Departments')">
<x-slot:header>
<x-page-header :title="__('Departments')" :subtitle="__('Departments group majors. Open a department to see its majors.')"/>
</x-slot:header>
<div class="iis-grid iis-grid-aside">
  <x-card :title="trans_choice(':count department|:count departments', $departments->count(), ['count' => Khmer::digits($departments->count())])" flush>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col" class="num">{{ __('Majors') }}</th><th scope="col" class="num">{{ __('Cohorts') }}</th><th scope="col" class="num">{{ __('Students') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
        @forelse($departments as $item)
          <tr>
            <td data-label="{{ __('Name') }}"><a href="{{ route('majors.index', ['department' => $item->id]) }}">{{ $item->name }}</a>@if($item->code)<span class="sub">{{ __('Code') }}: {{ $item->code }}</span>@endif</td>
            <td data-label="{{ __('Majors') }}" class="num">{{ Khmer::digits($item->majors_count) }}</td>
            <td data-label="{{ __('Cohorts') }}" class="num">{{ Khmer::digits($item->cohorts_count) }}</td>
            <td data-label="{{ __('Students') }}" class="num">{{ Khmer::digits($item->students_count) }}</td>
            <td class="actions">
              @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('departments.edit', $item) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $item->name }}</span></a>@endif
              @if($access['delete'] && ! ($item->majors_count + $item->cohorts_count + $item->students_count))
                <form method="post" action="{{ route('departments.destroy', $item) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $item->name]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}</button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5"><x-empty :message="__('Add the first department.')"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </x-card>
  @if($access['create'])
  <form method="post" action="{{ route('departments.store') }}">
    @csrf
    <x-card :title="__('Add department')">
      @include('academic.forms.department', ['record' => $department])
      <div class="iis-form-actions"><button class="iis-btn" type="submit">{{ __('Add') }}</button></div>
    </x-card>
  </form>
  @endif
</div>
</x-app-layout>
