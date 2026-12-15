@php
  use App\Enums\Role;
  use App\Support\Khmer;
  $titles = ['intern' => __('Students'), 'supervisor' => __('Supervisors'), 'admin' => __('Administrators'), 'super_admin' => __('Administrators')];
  $title = $titles[$role] ?? __('User Accounts');
@endphp
<x-app-layout :title="$title">
<x-slot:header>
<x-page-header :title="$title" :subtitle="trans_choice(':count account|:count accounts', $users->total(), ['count' => Khmer::digits($users->total())])">
  @if($access['create'])
    <x-slot:actions><a class="iis-btn" href="{{ route('users.create', array_filter(['role' => $role])) }}"><x-icon name="plus" :size="16"/> {{ __('Add user') }}</a></x-slot:actions>
  @endif
</x-page-header>
</x-slot:header>
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Name, email or student ID')">
      <div class="iis-field">
        <label for="filter-role">{{ __('Role') }}</label>
        <select class="iis-select" id="filter-role" name="role">
          <option value="">{{ __('All roles') }}</option>
          @foreach($roles as $value)<option value="{{ $value }}" @selected($role === $value)>{{ Role::labelFor($value) }}</option>@endforeach
        </select>
      </div>
      <div class="iis-field">
        <label for="filter-status">{{ __('Status') }}</label>
        <select class="iis-select" id="filter-status" name="status">
          <option value="">{{ __('All statuses') }}</option>
          @foreach(['active', 'inactive', 'pending', 'rejected'] as $value)<option value="{{ $value }}" @selected(request('status') === $value)>{{ \App\Support\Status::label($value) }}</option>@endforeach
        </select>
      </div>
    </x-search-filter>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Role') }}</th><th scope="col">{{ __('Student ID') }}</th><th scope="col">{{ __('Phone') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Last login') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
      <tbody>
      @forelse($users as $u)
        <tr>
          <td data-label="{{ __('Name') }}"><a href="{{ route('users.show', $u) }}">{{ $u->name }}</a><span class="sub">{{ $u->email }}</span></td>
          <td data-label="{{ __('Role') }}">{{ $u->role_label }}</td>
          <td data-label="{{ __('Student ID') }}" @class(['is-empty' => ! $u->student_id])>{{ $u->student_id ?: '—' }}</td>
          <td data-label="{{ __('Phone') }}" @class(['text-nowrap', 'is-empty' => ! $u->phone])>{{ $u->phone ?: '—' }}</td>
          <td data-label="{{ __('Status') }}"><x-status :value="$u->status"/></td>
          <td data-label="{{ __('Last login') }}">{{ Khmer::lastSeen($u->last_login_at) }}</td>
          <td class="actions">
            @if($access['edit'])<a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('users.edit', $u) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $u->name }}</span></a>@endif
            @if($access['delete'] && ! $u->is(auth()->user()))
              <form method="post" action="{{ route('users.destroy', $u) }}" class="d-inline" data-confirm="{{ __('Delete the account of :name? This cannot be undone.', ['name' => $u->name]) }}">
                @csrf @method('DELETE')
                <button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}<span class="visually-hidden"> {{ $u->name }}</span></button>
              </form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="7"><x-empty :message="__('Change the filters or add a user.')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($users->hasPages())
    <x-slot:footer>
      <span>{{ Khmer::digits(__('Showing :from–:to of :total', ['from' => $users->firstItem(), 'to' => $users->lastItem(), 'total' => $users->total()])) }}</span>
      {{ $users->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>
</x-app-layout>
