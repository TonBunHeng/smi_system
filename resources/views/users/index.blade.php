@extends('layouts.app') @section('title',__('Users')) @section('mainclass','pg-users') @section('content')
@use('App\Support\Khmer')
<nav class="tabs">
@foreach([''=>'All','admin'=>'Administrators','supervisor'=>'Supervisors','intern'=>'Students'] as $value=>$label)
  <a href="{{ route('users.index',['role'=>$value]) }}" @class(['on'=>(string)request('role')===$value])>{{ __($label) }}</a>
@endforeach
</nav>
<form class="u-toolbar" method="get">
  <div class="sbox"><x-icon name="search" :size="18"/><input type="search" class="search" name="q" aria-label="{{ __('Search') }}" value="{{ request('q') }}" placeholder="{{ __('Search users') }}…"></div>
  <select aria-label="{{ __('Role') }}" name="role" onchange="this.form.submit()"><option value="">{{ __('All roles') }}</option>@foreach(['admin'=>'Admin','supervisor'=>'Supervisor','intern'=>'Intern'] as $k=>$v)<option value="{{ $k }}" @selected(request('role')===$k)>{{ $v }}</option>@endforeach</select>
  @if($access['create'])
    <button type="button" class="addu" id="openAddUser"><x-icon name="plus" :size="18"/> {{ __('Add user') }}</button>
  @endif
</form>
<div class="u-panel">
<div class="table-scroll" tabindex="0"><table class="u-table">
  <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Status') }}</th><th>{{ __('Last login') }}</th><th>{{ __('Actions') }}</th></tr></thead>
  <tbody>
  @forelse($users as $u)
    <tr>
      <td><div class="nm">@if($u->avatar)<img src="{{ $u->avatar_url }}" alt="">@else<span class="initials">{{ mb_strtoupper(mb_substr($u->name,0,1)) }}</span>@endif<a href="{{ route('users.show',$u) }}">{{ $u->name }}</a></div></td>
      <td>{{ $u->email }}</td>
      <td class="role" data-label="{{ __('Role') }}">{{ ucfirst($u->role) }}</td>
      <td data-label="{{ __('Phone') }}">{{ $u->phone ?: "—" }}</td>
      <td><span class="pill pill-{{ $u->status }}">{{ $u->status==='pending' ? __('Pending') : Khmer::status($u->status) }}</span></td>
      <td class="seen" data-label="{{ __('Last login') }}">{{ Khmer::lastSeen($u->last_login_at) }}</td>
      <td class="text-nowrap">
        @if($access['edit'])
          <button type="button" class="icon-btn js-edit-user" data-id="{{ $u->id }}" data-user="{{ json_encode($u->only(['name','email','phone','role','status']),JSON_UNESCAPED_UNICODE) }}" data-avatar="{{ $u->avatar ? $u->avatar_url : '' }}" title="{{ __('Edit') }}"><x-icon name="edit" :size="28"/></button>
        @endif
        @if($access['delete'] && !$u->is(auth()->user()))
          <button type="button" class="icon-btn del js-delete" data-action="{{ route('users.destroy',$u) }}" data-name="{{ $u->name }}" title="{{ __('Delete') }}"><x-icon name="trash" :size="28"/></button>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="7" class="text-center py-4">{{ __('No users') }}</td></tr>
  @endforelse
  </tbody>
</table></div>
<div class="px-2 pb-2">{{ $users->links('pagination::bootstrap-5') }}</div>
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
    $('userTitle').textContent = edit ? '{{ __('Edit user') }}' : '{{ __('New user') }}';
    $('userAvatarLink').textContent = edit ? '{{ __('Change image') }}' : '{{ __('Upload image') }}';
    $('userSubmit').textContent = edit ? '{{ __('Save') }}' : '{{ __('Add') }}';
    $('userInviteWrap').hidden = edit; $('userActiveWrap').hidden = !edit;
    form.action = edit ? base + '/' + id : base; $('userMethod').disabled = !edit;
    const map = {name:'u_name',email:'u_email',phone:'u_phone',role:'u_role'};
    Object.entries(map).forEach(([k, f]) => { if (d[k] != null) $(f).value = d[k]; });
    if (edit) $('u_active').checked = d.status === 'active';
    modal.show();
  }
  $('openAddUser')?.addEventListener('click', () => open('add'));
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
