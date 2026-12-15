@extends('layouts.app') @section('title','អ្នកប្រើប្រាស់') @section('mainclass','pg-users') @section('content')
@use('App\Support\Khmer')
<form class="u-toolbar" method="get">
  <input class="search" name="q" value="{{ request('q') }}" placeholder="ស្វែងរកអ្នកប្រើប្រាស់...">
  <select name="role" onchange="this.form.submit()"><option value="">តួនាទីទាំងអស់</option>@foreach(['admin'=>'Admin','supervisor'=>'Supervisor','intern'=>'Intern'] as $k=>$v)<option value="{{ $k }}" @selected(request('role')===$k)>{{ $v }}</option>@endforeach</select>
  <button type="button" class="addu" id="openAddUser">+ បន្ថែមអ្នកប្រើប្រាស់</button>
</form>
<div class="u-panel">
<table class="u-table">
  <thead><tr><th>ឈ្មោះ</th><th>អ៊ីមែល</th><th>តួនាទី</th><th>លេខទូរស័ព្ទ</th><th>ស្ថានភាព</th><th>ចូលចុងក្រោយ</th><th>សកម្មភាព</th></tr></thead>
  <tbody>
  @forelse($users as $u)
    <tr>
      <td><div class="nm"><img src="{{ $u->avatar_url }}" alt=""><a href="{{ route('users.show',$u) }}">{{ $u->name }}</a></div></td>
      <td>{{ $u->email }}</td>
      <td class="role">{{ ucfirst($u->role) }}</td>
      <td>{{ $u->phone }}</td>
      <td><span class="pill pill-{{ $u->status }}">{{ $u->status==='pending' ? 'រង់ចាំ' : Khmer::status($u->status) }}</span></td>
      <td class="seen">{{ Khmer::lastSeen($u->last_login_at) }}</td>
      <td class="text-nowrap">
        <button type="button" class="icon-btn js-edit-user" data-id="{{ $u->id }}" data-user="{{ json_encode($u->only(['name','email','phone','role','status']),JSON_UNESCAPED_UNICODE) }}" data-avatar="{{ $u->avatar ? $u->avatar_url : '' }}" title="កែសម្រួល"><x-icon name="edit" :size="28"/></button>
        <button type="button" class="icon-btn del js-delete" data-action="{{ route('users.destroy',$u) }}" data-name="{{ $u->name }}" title="លុប"><x-icon name="trash" :size="28"/></button>
      </td>
    </tr>
  @empty
    <tr><td colspan="7" class="text-center py-4">No records.</td></tr>
  @endforelse
  </tbody>
</table>
<div class="px-2 pb-2">{{ $users->links() }}</div>
</div>
@include('users._modal')
@include('partials.delete-modal',['nameClass'=>'text-danger'])
@endsection
@push('scripts')
<script>
(() => {
  const $ = id => document.getElementById(id), form = $('userForm'), modal = new bootstrap.Modal($('userModal')), base = @json(route('users.store'));
  const DEFAULT = @json(\App\Models\User::defaultAvatar());
  const preview = src => { $('userAvatarPreview').src = src || DEFAULT; };
  function open(mode, d = {}, id = '', avatar = '') {
    form.reset(); preview(avatar); const edit = mode === 'edit';
    $('userMode').value = mode; $('userId').value = id;
    $('userTitle').textContent = edit ? 'កែសម្រួលអ្នកប្រើប្រាស់' : 'បន្ថែមអ្នកប្រើប្រាស់ថ្មី';
    $('userAvatarLink').textContent = edit ? 'ប្តូររូបភាព' : 'ផ្ទុករូបភាព';
    $('userSubmit').textContent = edit ? 'រក្សាទុក' : 'បន្ថែម';
    $('userInviteWrap').hidden = edit; $('userActiveWrap').hidden = !edit;
    form.action = edit ? base + '/' + id : base; $('userMethod').disabled = !edit;
    const map = {name:'u_name',email:'u_email',phone:'u_phone',role:'u_role'};
    Object.entries(map).forEach(([k, f]) => { if (d[k] != null) $(f).value = d[k]; });
    if (edit) $('u_active').checked = d.status === 'active';
    modal.show();
  }
  $('openAddUser').onclick = () => open('add');
  document.querySelectorAll('.js-edit-user').forEach(b => b.onclick = () => open('edit', JSON.parse(b.dataset.user), b.dataset.id, b.dataset.avatar));
  $('userAvatar').onchange = e => { const f = e.target.files[0]; if (f) preview(URL.createObjectURL(f)); };
  const dm = new bootstrap.Modal($('deleteModal'));
  document.querySelectorAll('.js-delete').forEach(b => b.onclick = () => { $('deleteForm').action = b.dataset.action; $('deleteName').textContent = b.dataset.name; dm.show(); });
  @if($errors->any() && old('_mode'))
    open(@json(old('_mode')), {}, @json(old('_id')));
    @foreach(['name'=>'u_name','email'=>'u_email','phone'=>'u_phone','role'=>'u_role'] as $k=>$f) $('{{ $f }}').value = @json(old($k,'')); @endforeach
  @elseif(request('edit'))
    document.querySelector('.js-edit-user[data-id="{{ (int)request('edit') }}"]')?.click();
  @endif
})();
</script>
@endpush
