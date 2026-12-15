@extends('layouts.app') @section('title','ក្រុមហ៊ុន/ស្ថាប័ន') @section('mainclass','pg-companies') @section('content')
<div class="stat-row">
  <div class="stat-box"><span>ក្រុមហ៊ុនសរុប</span><strong>{{ $stats['total'] }}</strong></div>
  <div class="stat-box green"><span>កំពុងសកម្ម</span><strong>{{ $stats['active'] }}</strong></div>
  <div class="stat-box orange"><span>រង់ចាំអនុម័ត</span><strong>{{ $stats['pending'] }}</strong></div>
  <div class="stat-box yellow"><span>Intern ដាក់រួម</span><strong>{{ $stats['interns'] }}</strong></div>
</div>
<div class="list-panel">
  <form class="toolbar" method="get">
    <input class="search" name="q" placeholder="ស្វែងរកក្រុមហ៊ុន...." value="{{ request('q') }}">
    <select class="sel" name="status" onchange="this.form.submit()">
      <option value="">ស្ថានភាពទាំងអស់</option>
      @foreach(['active','pending','inactive'] as $k)<option value="{{ $k }}" @selected(request('status')===$k)>{{ \App\Support\Khmer::status($k) }}</option>@endforeach
    </select>
    <button type="button" class="btn-blue" id="openAddCompany"><x-icon name="plus" :size="20"/> បន្ថែមក្រុមហ៊ុន</button>
  </form>
  <table class="dtable">
    <thead><tr><th></th><th></th><th>ក្រុមហ៊ុន/ស្ថាប័ន</th><th>វិស័យ</th><th>អ្នកទំនាក់ទំនង</th><th>Intern</th><th>អ៊ីមែល</th><th>ស្ថានភាព</th><th>សកម្មភាព</th></tr></thead>
    <tbody>
    @forelse($companies as $company)
      <tr>
        <td>{{ $companies->firstItem()+$loop->index }}</td>
        <td><span class="logo-sq">@if($company->logo_url)<img src="{{ $company->logo_url }}" alt="">@else{{ mb_substr($company->name,0,1) }}@endif</span></td>
        <td><a href="{{ route('companies.show',$company) }}">{{ $company->name }}</a></td>
        <td>{{ $company->industry }}</td>
        <td>{{ $company->contact_name }}</td>
        <td><strong>{{ $company->working_count }}</strong></td>
        <td>{{ $company->email }}</td>
        <td><span class="pill pill-{{ $company->status }}">{{ \App\Support\Khmer::status($company->status) }}</span></td>
        <td class="text-nowrap">
          <button type="button" class="icon-btn js-edit-company" data-id="{{ $company->id }}" data-company="{{ json_encode($company->only(['name','industry','email','contact_name','phone','contact_email','status','max_interns']),JSON_UNESCAPED_UNICODE) }}" data-logo="{{ $company->logo_url }}" title="កែសម្រួល"><x-icon name="edit" :size="26"/></button>
          <button type="button" class="icon-btn del js-delete" data-action="{{ route('companies.destroy',$company) }}" data-name="{{ $company->name }}" title="លុប"><x-icon name="trash" :size="26"/></button>
        </td>
      </tr>
    @empty
      <tr><td colspan="9" class="text-center py-4">No companies found.</td></tr>
    @endforelse
    </tbody>
  </table>
  <div class="px-4 pb-3 pt-2">{{ $companies->links() }}</div>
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
    $('companyTitle').textContent = mode === 'edit' ? 'កែសម្រួល' : 'បន្ថែមក្រុមហ៊ុន/ស្ថាប័នថ្មី';
    form.action = mode === 'edit' ? base + '/' + id : base;
    $('companyMethod').value = 'PUT'; $('companyMethod').disabled = mode !== 'edit';
    const map = {name:'c_name',industry:'c_industry',email:'c_email',contact_name:'c_contact',phone:'c_phone',contact_email:'c_contact_email',status:'c_status',max_interns:'c_max'};
    Object.entries(map).forEach(([k, f]) => { if (d[k] !== undefined && d[k] !== null) $(f).value = d[k]; });
    modal.show();
  }
  $('openAddCompany').onclick = () => open('add');
  document.querySelectorAll('.js-edit-company').forEach(b => b.onclick = () => open('edit', JSON.parse(b.dataset.company), b.dataset.id, b.dataset.logo));
  $('companyLogo').onchange = e => { const f = e.target.files[0]; if (f) preview(URL.createObjectURL(f)); };
  $('addIndustry').onclick = () => { const v = (prompt('ឈ្មោះវិស័យថ្មី') || '').trim(); if (!v) return;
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
