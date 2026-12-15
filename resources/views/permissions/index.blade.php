@extends('layouts.app') @section('title','សិទ្ធិប្រើប្រាស់') @section('mainclass','pg-mod') @section('content')
@use('App\Models\RolePermission','RP')
<form class="mod-toolbar" method="get">
  <span class="muted">កំពុងកែសម្រួលសិទ្ធិសម្រាប់:</span>
  <select name="role" onchange="this.form.submit()">@foreach(RP::ROLES as $k=>$v)<option value="{{ $k }}" @selected($role===$k)>{{ $v }}</option>@endforeach</select>
</form>
<form method="post" action="{{ route('permissions.update') }}" class="box">
  @csrf <input type="hidden" name="role" value="{{ $role }}">
  <table class="pm">
    <thead><tr><th style="text-align:left;width:30%">ម៉ូឌុល</th>@foreach(RP::ACTIONS as $a=>$l)<th>{{ $l }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach(RP::MODULES as $m=>$mLabel)
      <tr><td>{{ $mLabel }}</td>
        @foreach(RP::ACTIONS as $a=>$l)
          <td class="c"><label class="tg"><input type="checkbox" name="perm[{{ $m }}][{{ $a }}]" value="1" @checked($matrix[$m][$a])><span></span></label></td>
        @endforeach
      </tr>
    @endforeach
    </tbody>
  </table>
  <div class="form-actions"><a class="btn-line" href="{{ route('permissions.index',['role'=>$role]) }}">បោះបង់</a><button class="btn-blue-sm">រក្សាទុក</button></div>
</form>
@endsection
