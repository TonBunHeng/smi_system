@use('App\Models\RolePermission')
@use('App\Support\Khmer')
<x-app-layout :title="__('Permissions')">
<x-slot:header>
<x-page-header :title="__('Permissions')" :subtitle="__('Choose what each role can see and change. Super Admins always have every permission.')"/>
</x-slot:header>
<nav aria-label="{{ __('Role') }}">
  <ul class="iis-tabs">
    @foreach(RolePermission::ROLES as $value => $label)
      <li><a href="{{ route('permissions.index', ['role' => $value]) }}" @if($role === $value) aria-current="page" @endif>{{ __($label) }}</a></li>
    @endforeach
  </ul>
</nav>
<form method="post" action="{{ route('permissions.update') }}" id="permissions-form">
  @csrf
  <input type="hidden" name="role" value="{{ $role }}">
  <x-card flush>
    <x-slot:filters>
      <p class="iis-filter-note">
        {{ __(':count of :total modules are visible to this role.', ['count' => Khmer::digits($visible), 'total' => Khmer::digits(count(RolePermission::MODULES))]) }}
        @unless($saved) {{ __('These are the default permissions; saving stores them for this role.') }}@endunless
      </p>
    </x-slot:filters>
    <div class="iis-table-wrap">
      <table class="iis-table iis-matrix">
        <caption class="visually-hidden">{{ __('Permissions for :role', ['role' => __(RolePermission::ROLES[$role])]) }}</caption>
        <thead><tr>
          <th scope="col">{{ __('Module') }}</th>
          @foreach(RolePermission::ACTIONS as $label)<th scope="col" class="center">{{ __($label) }}</th>@endforeach
        </tr></thead>
        <tbody>
        @foreach(RolePermission::MODULES as $module => $moduleLabel)
          <tr data-module>
            <th scope="row">{{ __($moduleLabel) }}</th>
            @foreach(RolePermission::ACTIONS as $action => $label)
              <td class="center">
                <input class="iis-checkbox" type="checkbox" id="perm-{{ $module }}-{{ $action }}" name="perm[{{ $module }}][{{ $action }}]" value="1" data-action="{{ $action }}" @checked($matrix[$module][$action])>
                <label class="visually-hidden" for="perm-{{ $module }}-{{ $action }}">{{ __($moduleLabel) }}: {{ __($label) }}</label>
              </td>
            @endforeach
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
    <x-slot:footer>
      <span class="iis-help">{{ __('Create, edit and delete include view.') }}</span>
      <div class="iis-actions">
        <a class="iis-btn iis-btn-secondary" href="{{ route('permissions.index', ['role' => $role]) }}">{{ __('Cancel') }}</a>
        <button class="iis-btn" type="submit">{{ __('Save permissions') }}</button>
      </div>
    </x-slot:footer>
  </x-card>
</form>
@push('scripts')
<script>
// Ticking create, edit or delete also ticks view; unticking view clears the others.
document.getElementById('permissions-form').addEventListener('change', event => {
  const box = event.target, row = box.closest('[data-module]');
  if (!row || !box.dataset.action) return;
  const view = row.querySelector('[data-action="view"]');
  if (box.dataset.action !== 'view' && box.checked) view.checked = true;
  if (box.dataset.action === 'view' && !box.checked) row.querySelectorAll('[data-action]').forEach(b => { b.checked = false; });
});
</script>
@endpush
</x-app-layout>
