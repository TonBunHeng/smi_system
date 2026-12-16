@use('App\Support\Khmer')
<x-app-layout :title="__('Student Registrations')">
<x-slot:header>
<x-page-header :title="__('Student Registrations')" :subtitle="__('Accounts created through the sign-up page wait here until an administrator approves them.')">
  <x-slot:actions><a class="iis-btn iis-btn-secondary" href="{{ route('registrations.applications') }}">{{ __('Internship Applications') }}</a></x-slot:actions>
</x-page-header>
</x-slot:header>
<nav aria-label="{{ __('Registration status') }}">
  <ul class="iis-tabs">
    @foreach(['pending' => __('Awaiting approval'), 'approved' => __('Approved'), 'rejected' => __('Rejected')] as $value => $label)
      <li><a href="{{ route('registrations.index', ['tab' => $value] + request()->only('role')) }}" @if($tab === $value) aria-current="page" @endif>{{ $label }}<span class="count">{{ Khmer::digits($counts[$value]) }}</span></a></li>
    @endforeach
  </ul>
</nav>
@error('user')<div class="iis-alert iis-alert-danger" role="alert">{{ $message }}</div>@enderror
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Name, email or student ID')" :keep="['tab']">
      <div class="iis-field"><label for="f-role">{{ __('Role') }}</label>
        <select class="iis-select" id="f-role" name="role">
          <option value="">{{ __('All roles') }}</option>
          <option value="intern" @selected(request('role') === 'intern')>{{ __('Student') }}</option>
          <option value="supervisor" @selected(request('role') === 'supervisor')>{{ __('Supervisor') }}</option>
        </select></div>
    </x-search-filter>
  </x-slot:filters>
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Role') }}</th><th scope="col">{{ __('Major / cohort') }}</th>
        <th scope="col">{{ __('Registered') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr></thead>
      <tbody>
      @forelse($users as $u)
        <tr>
          <td data-label="{{ __('Name') }}">
            @if($canViewUsers)<a href="{{ route('users.show', $u) }}">{{ $u->name }}</a>@else{{ $u->name }}@endif
            <span class="sub">{{ $u->email }}@if($u->student_id) · {{ $u->student_id }}@endif</span>
          </td>
          <td data-label="{{ __('Role') }}">{{ $u->role_label }}</td>
          <td data-label="{{ __('Major / cohort') }}">{{ $u->majorRecord?->name ?? $u->major ?? '—' }}@if($u->cohort)<span class="sub">{{ collect([$u->cohort->academic_year, $u->cohort->semester, $u->cohort->department, $u->cohort->batch])->filter(fn ($v) => (string) $v !== '')->implode(' · ') }}</span>@endif</td>
          <td data-label="{{ __('Registered') }}">{{ Khmer::date($u->created_at) }}<span class="sub">{{ Khmer::since($u->created_at) }}</span></td>
          <td class="actions">
            @if($access['edit'] && $tab !== 'approved')
              <form method="post" action="{{ route('registrations.approve', $u) }}" class="d-inline">@csrf<button class="iis-btn iis-btn-sm">{{ __('Approve') }}<span class="visually-hidden"> {{ $u->name }}</span></button></form>
            @endif
            @if($access['edit'] && $tab === 'pending')
              <form method="post" action="{{ route('registrations.reject', $u) }}" class="d-inline" data-confirm="{{ __('Reject the registration of :name? They will not be able to sign in.', ['name' => $u->name]) }}">@csrf<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Reject') }}<span class="visually-hidden"> {{ $u->name }}</span></button></form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5"><x-empty :title="__('No requests in this list')"/></td></tr>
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
