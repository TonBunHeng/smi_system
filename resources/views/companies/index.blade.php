@extends('layouts.app') @section('title',__('Companies')) @section('mainclass','pg-companies') @section('content')
<div class="stat-row">
  <div class="stat-box"><span>{{ __('Total companies') }}</span><strong>{{ $stats['total'] }}</strong></div>
  <div class="stat-box green"><span>{{ __('Active companies') }}</span><strong>{{ $stats['active'] }}</strong></div>
  <div class="stat-box orange"><span>{{ __('Awaiting approval') }}</span><strong>{{ $stats['pending'] }}</strong></div>
  <div class="stat-box yellow"><span>{{ __('Working students') }}</span><strong>{{ $stats['interns'] }}</strong></div>
</div>
<form class="toolbar" method="get">
    <div class="sbox"><x-icon name="search" :size="18"/><input type="search" class="search" name="q" aria-label="{{ __('Search') }}" placeholder="{{ __('Search companies') }}…" value="{{ request('q') }}"></div>
    <select class="sel" name="status" aria-label="{{ __('Status') }}" onchange="this.form.submit()">
      <option value="">{{ __('Any status') }}</option>
      @foreach(['active','pending','inactive'] as $k)<option value="{{ $k }}" @selected(request('status')===$k)>{{ \App\Support\Khmer::status($k) }}</option>@endforeach
    </select>
    @if($access['create'])
      <button type="button" class="btn-blue" id="openAddCompany"><x-icon name="plus" :size="20"/> {{ __('Add company') }}</button>
    @endif
</form>
<div class="list-panel">
  <div class="table-scroll" tabindex="0"><table class="dtable">
    <thead><tr><th></th><th></th><th>{{ __('Companies') }}</th><th>{{ __('Industry') }}</th><th>{{ __('Contact') }}</th><th>Intern</th><th>{{ __('Email') }}</th><th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th></tr></thead>
    <tbody>
    @forelse($companies as $company)
      <tr>
        <td>{{ $companies->firstItem()+$loop->index }}</td>
        <td><span class="logo-sq">@if($company->logo_url)<img src="{{ $company->logo_url }}" alt="">@else{{ mb_substr($company->name,0,1) }}@endif</span></td>
        <td><a href="{{ route('companies.show',$company) }}">{{ $company->name }}</a></td>
        <td data-label="{{ __('Industry') }}">{{ $company->industry }}</td>
        <td data-label="{{ __('Contact') }}">{{ $company->contact_name ?: "—" }}</td>
        <td data-label="{{ __('Student') }}"><strong>{{ $company->working_count }}</strong></td>
        <td>{{ $company->email }}</td>
        <td><span class="pill pill-{{ $company->status }}">{{ \App\Support\Khmer::status($company->status) }}</span></td>
        <td class="text-nowrap">
          @if($access['edit'])
            <button type="button" class="icon-btn js-edit-company" data-id="{{ $company->id }}" data-company="{{ json_encode($company->only(['name','industry','email','contact_name','phone','contact_email','status','max_interns']),JSON_UNESCAPED_UNICODE) }}" data-logo="{{ $company->logo_url }}" title="{{ __('Edit') }}"><x-icon name="edit" :size="26"/></button>
          @endif
          @if($access['delete'])
            <button type="button" class="icon-btn del js-delete" data-action="{{ route('companies.destroy',$company) }}" data-name="{{ $company->name }}" title="{{ __('Delete') }}"><x-icon name="trash" :size="26"/></button>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="9" class="text-center py-4">{{ __('No companies') }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
  <div class="px-4 pb-3 pt-2">{{ $companies->links('pagination::bootstrap-5') }}</div>
</div>
@include('companies._modal')
@include('partials.delete-modal')
@endsection
@push('scripts')
<script>
(() => {
  const el = document.getElementById('companyModal'), modal = new bootstrap.Modal(el), form = document.getElementById('companyForm');
  const base = @json(route('companies.store')), $ = id => document.getElementById(id);
  const preview = (src) => { const i = $('companyLogoPreview'); i.src = src || ''; i.hidden = !src; };
  function open(mode, d = {}, id = '', logo = '') {
    form.reset(); preview(logo);
    $('companyMode').value = mode; $('companyId').value = id;
    $('companyTitle').textContent = mode === 'edit' ? '{{ __('Edit') }}' : '{{ __('New company') }}';
    form.action = mode === 'edit' ? base + '/' + id : base;
    $('companyMethod').value = 'PUT'; $('companyMethod').disabled = mode !== 'edit';
    const map = {name:'c_name',industry:'c_industry',email:'c_email',contact_name:'c_contact',phone:'c_phone',contact_email:'c_contact_email',status:'c_status',max_interns:'c_max'};
    Object.entries(map).forEach(([k, f]) => { if (d[k] !== undefined && d[k] !== null) $(f).value = d[k]; });
    modal.show();
  }
  $('openAddCompany')?.addEventListener('click', () => open('add'));
  document.querySelectorAll('.js-edit-company').forEach(b => b.onclick = () => open('edit', JSON.parse(b.dataset.company), b.dataset.id, b.dataset.logo));
  $('companyLogo').onchange = e => { const f = e.target.files[0]; if (f) preview(URL.createObjectURL(f)); };
  $('addIndustry').onclick = () => { const v = (prompt('{{ __('New industry') }}') || '').trim(); if (!v) return;
    const s = $('c_industry'); let o = [...s.options].find(x => x.value.toLowerCase() === v.toLowerCase());
    if (!o) { o = new Option(v, v); s.add(o); } s.value = o.value; };
  const dm = new bootstrap.Modal($('deleteModal'));
  document.querySelectorAll('.js-delete').forEach(b => b.onclick = () => { $('deleteForm').action = b.dataset.action; $('deleteName').textContent = b.dataset.name; dm.show(); });
  @if($errors->any() && old('_mode'))
    open(@json(old('_mode')), {}, @json(old('_id')));
    @foreach(['name'=>'c_name','industry'=>'c_industry','email'=>'c_email','contact_name'=>'c_contact','phone'=>'c_phone','contact_email'=>'c_contact_email','status'=>'c_status','max_interns'=>'c_max'] as $k=>$f) $('{{ $f }}').value = @json(old($k,'')); @endforeach
  @elseif(request('edit'))
    document.querySelector('.js-edit-company[data-id="{{ (int)request('edit') }}"]')?.click();
  @endif
})();
</script>
@endpush
