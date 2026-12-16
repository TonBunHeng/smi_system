@use('App\Support\Khmer')
@use('App\Support\Status')
<x-app-layout :title="__('Companies / Organizations')">
<x-slot:header>
<x-page-header :title="__('Companies / Organizations')" :subtitle="__('Partner organisations that host internship programs.')">
  @if($access['create'])
    <x-slot:actions><button type="button" class="iis-btn" data-dialog="company-dialog"><x-icon name="plus" :size="16"/> {{ __('Add company') }}</button></x-slot:actions>
  @endif
</x-page-header>
</x-slot:header>
<div class="iis-stats">
  <x-stat :label="__('Total companies')" :value="Khmer::digits($stats['total'])"/>
  <x-stat :label="__('Active companies')" :value="Khmer::digits($stats['active'])" :href="route('companies.index', ['status' => 'active'])" tone="navy"/>
  <x-stat :label="__('Awaiting approval')" :value="Khmer::digits($stats['pending'])" :href="route('companies.index', ['status' => 'pending'])" :tone="$stats['pending'] ? 'warning' : null"/>
  <x-stat :label="__('Students on placement')" :value="Khmer::digits($stats['interns'])" tone="info"/>
</div>
@error('company')<div class="iis-alert iis-alert-danger" role="alert">{{ $message }}</div>@enderror
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Company, industry or contact')">
      <div class="iis-field"><label for="f-industry">{{ __('Industry') }}</label>
        <select class="iis-select" id="f-industry" name="industry"><option value="">{{ __('All industries') }}</option>@foreach($industries as $industry)<option value="{{ $industry }}" @selected(request('industry') === $industry)>{{ $industry }}</option>@endforeach</select></div>
      <div class="iis-field"><label for="f-status">{{ __('Status') }}</label>
        <select class="iis-select" id="f-status" name="status"><option value="">{{ __('All statuses') }}</option>@foreach(['active', 'pending', 'inactive'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ Status::label($s) }}</option>@endforeach</select></div>
    </x-search-filter>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Company') }}</th><th scope="col">{{ __('Contact') }}</th><th scope="col" class="num">{{ __('Programs') }}</th>
        <th scope="col" class="num">{{ __('Students on placement') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr></thead>
      <tbody>
      @forelse($companies as $company)
        <tr>
          <td data-label="{{ __('Company') }}">
            <div class="iis-entity">
              @if($company->logo_url)<img class="iis-logo" src="{{ $company->logo_url }}" alt="">@else<span class="iis-logo" aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}</span>@endif
              <span><a href="{{ route('companies.show', $company) }}">{{ $company->name }}</a><span class="sub">{{ $company->industry }}</span></span>
            </div>
          </td>
          <td data-label="{{ __('Contact') }}">
            @php($reach = $company->phone ?: $company->email)
            @if($company->contact_name){{ $company->contact_name }}@if($reach)<span class="sub">{{ $reach }}</span>@endif
            @else<span class="iis-break">{{ $reach ?: '—' }}</span>@endif
          </td>
          <td data-label="{{ __('Programs') }}" class="num">{{ Khmer::digits($company->programs_count) }}</td>
          <td data-label="{{ __('Students on placement') }}" class="num text-nowrap">{{ Khmer::digits($company->working_count) }}@if($company->max_interns) <span class="iis-of">{{ __('of :max', ['max' => Khmer::digits($company->max_interns)]) }}</span>@endif</td>
          <td data-label="{{ __('Status') }}"><x-status :value="$company->status"/></td>
          <td class="actions">
            @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('companies.edit', $company) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $company->name }}</span></a>@endif
            @if($access['delete'] && ! $company->programs_count)
              <form method="post" action="{{ route('companies.destroy', $company) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $company->name]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}<span class="visually-hidden"> {{ $company->name }}</span></button></form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6"><x-empty :title="__('No companies')" :message="$access['create'] ? __('Add the first partner company.') : null"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($companies->hasPages())
    <x-slot:footer>
      <span>{{ Khmer::digits(__('Showing :from–:to of :total', ['from' => $companies->firstItem(), 'to' => $companies->lastItem(), 'total' => $companies->total()])) }}</span>
      {{ $companies->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>

@if($access['create'])
<dialog class="iis-dialog iis-dialog-wide" id="company-dialog" aria-labelledby="company-title" @if($errors->hasAny(['name', 'industry', 'email', 'phone', 'contact_name', 'contact_email', 'status', 'max_interns', 'address', 'logo', 'description'])) data-open @endif>
<form method="post" action="{{ route('companies.store') }}" enctype="multipart/form-data">
  @csrf
  <h2 id="company-title">{{ __('Add company') }}</h2>
  <div class="iis-dialog-body">@include('companies.form')</div>
  <div class="iis-form-actions">
    <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
    <button class="iis-btn" type="submit">{{ __('Save') }}</button>
  </div>
</form>
</dialog>
@endif
</x-app-layout>
