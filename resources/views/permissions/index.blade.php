@extends('layouts.app') @section('title',__('Permissions')) @section('mainclass','pg-mod') @section('content')
@use('App\Models\RolePermission','RP')
<form class="mod-toolbar" method="get">
  <span class="muted">{{ __('Role permissions') }}:</span>
  <select aria-label="{{ __('Role') }}" name="role" onchange="this.form.submit()">@foreach(RP::ROLES as $k=>$v)<option value="{{ $k }}" @selected($role===$k)>{{ __($v) }}</option>@endforeach</select>
</form>
<form method="post" action="{{ route('permissions.update') }}" class="box">
  @csrf <input type="hidden" name="role" value="{{ $role }}">
  <div class="table-scroll" tabindex="0"><table class="pm">
    <thead><tr><th style="text-align:left;width:30%">{{ __('Module') }}</th>@foreach(RP::ACTIONS as $a=>$l)<th>{{ __(ucfirst($a)) }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach(RP::MODULES as $m=>$mLabel)
      <tr><td>{{ __(ucfirst($m)) }}</td>
        @foreach(RP::ACTIONS as $a=>$l)
          <td class="c" data-label="{{ __(ucfirst($a)) }}"><label class="tg"><input type="checkbox" aria-label="{{ __(ucfirst($m)) }} · {{ __(ucfirst($a)) }}" name="perm[{{ $m }}][{{ $a }}]" value="1" @checked($matrix[$m][$a])><span></span></label></td>
        @endforeach
      </tr>
    @endforeach
    </tbody>
  </table></div>
  <div class="form-actions"><a class="btn-line" href="{{ route('permissions.index',['role'=>$role]) }}">{{ __('Cancel') }}</a><button class="btn-blue-sm">{{ __('Save') }}</button></div>
</form>
@endsection
