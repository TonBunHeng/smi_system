@php
  use App\Enums\Role;
  use App\Support\Khmer;
  $titles = ['intern' => __('Students'), 'supervisor' => __('Supervisors'), 'admin' => __('Administrators'), 'super_admin' => __('Administrators')];
  $title = $titles[$role] ?? __('User Accounts');
  $addLabels = ['intern' => __('Add student'), 'supervisor' => __('Add supervisor'), 'admin' => __('Add administrator'), 'super_admin' => __('Add administrator')];
  // On a role page (Students, Supervisors, Administrators) the role is fixed, so its filter and column are left out.
  $roleFilter = ! $role;
  $showRole = ! $role || $role === 'admin';
  $showStudentId = ! $role || $role === 'intern';
  $showMajor = $role === 'intern';
  $showLoad = $role === 'supervisor';
  // Phone is left out when nobody on this page has one.
  $showPhone = $users->contains(fn ($u) => filled($u->phone));
  $count = fn (array $roles, string $column = 'total') => Khmer::digits($summary?->only($roles)->sum($column) ?? 0);
  $columns = 3 + $showPhone + $showRole + $showStudentId + $showMajor + 2 * $showLoad;
@endphp
<x-app-layout :title="$title">
<x-slot:header>
<x-page-header :title="$title" :subtitle="trans_choice(':count account|:count accounts', $users->total(), ['count' => Khmer::digits($users->total())])">
  @if($access['create'])
    <x-slot:actions><a class="iis-btn" href="{{ route('users.create', array_filter(['role' => $role])) }}"><x-icon name="plus" :size="16"/> {{ $addLabels[$role] ?? __('Add user') }}</a></x-slot:actions>
  @endif
</x-page-header>
</x-slot:header>
@if($summary)
  <div class="iis-stats">
    <x-stat :label="__('Students')" :value="$count(['intern'])" :href="route('users.index', ['role' => 'intern'])"/>
    <x-stat :label="__('Supervisors')" :value="$count(['supervisor'])" :href="route('users.index', ['role' => 'supervisor'])" tone="navy"/>
    @if(in_array('admin', $roles, true))
      <x-stat :label="__('Administrators')" :value="$count(['admin', 'super_admin'])" :href="route('users.index', ['role' => 'admin'])" tone="info"/>
    @endif
    <x-stat :label="__('Awaiting approval')" :value="$count($roles, 'pending')" :href="route('registrations.index')" tone="warning"/>
  </div>
@endif
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="$showStudentId ? __('Name, email or student ID') : __('Name or email')" :keep="$role ? ['role'] : []">
      @if($roleFilter)
      <div class="iis-field">
        <label for="filter-role">{{ __('Role') }}</label>
        <select class="iis-select" id="filter-role" name="role">
          <option value="">{{ __('All roles') }}</option>
          @foreach($roles as $value)<option value="{{ $value }}" @selected($role === $value)>{{ Role::labelFor($value) }}</option>@endforeach
        </select>
      </div>
      @endif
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
      <thead><tr><th scope="col">{{ __('Name') }}</th>@if($showRole)<th scope="col">{{ __('Role') }}</th>@endif @if($showStudentId)<th scope="col">{{ __('Student ID') }}</th>@endif @if($showMajor)<th scope="col">{{ __('Major / cohort') }}</th>@endif @if($showLoad)<th scope="col">{{ __('Department') }}</th><th scope="col" class="num">{{ __('Running placements') }}</th>@endif @if($showPhone)<th scope="col">{{ __('Phone') }}</th>@endif<th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Last login') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
      <tbody>
      @forelse($users as $u)
        <tr>
          <td data-label="{{ __('Name') }}"><a href="{{ route('users.show', $u) }}">{{ $u->name }}</a><span class="sub">{{ $u->email }}</span></td>
          @if($showRole)<td data-label="{{ __('Role') }}">{{ $u->role_label }}</td>@endif
          @if($showStudentId)<td data-label="{{ __('Student ID') }}" @class(['text-nowrap', 'is-empty' => ! $u->student_id])>{{ $u->student_id ?: '—' }}</td>@endif
          @if($showMajor)
            @php($cohort = $u->cohort ? collect([$u->cohort->academic_year, $u->cohort->semester, $u->cohort->batch])->filter(fn ($v) => (string) $v !== '')->implode(' · ') : null)
            <td data-label="{{ __('Major / cohort') }}" @class(['is-empty' => ! ($u->majorRecord || $u->major || $cohort)])>{{ $u->majorRecord?->name ?? $u->major ?? '—' }}@if($cohort)<span class="sub">{{ $cohort }}</span>@endif</td>
          @endif
          @if($showLoad)
            <td data-label="{{ __('Department') }}" @class(['is-empty' => ! $u->department])>{{ $u->department?->name ?? '—' }}</td>
            <td data-label="{{ __('Running placements') }}" class="num"><a href="{{ route('supervisor-assignments.index', ['supervisor' => $u->id]) }}">{{ Khmer::digits($u->load) }}<span class="visually-hidden"> {{ $u->name }}</span></a></td>
          @endif
          @if($showPhone)<td data-label="{{ __('Phone') }}" @class(['text-nowrap', 'is-empty' => ! $u->phone])>{{ $u->phone ?: '—' }}</td>@endif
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
        <tr><td colspan="{{ $columns }}"><x-empty :message="request()->hasAny(['q', 'status']) ? __('Change the filters or add a user.') : __('No accounts yet. Use the add button to create one.')"/></td></tr>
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
