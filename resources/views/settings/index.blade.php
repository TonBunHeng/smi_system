@extends('layouts.app') @section('title',__('Settings')) @section('mainclass','pg-mod') @section('content')
<form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data" id="settingsForm">
  @csrf
  <div class="box mb-3">
    <div class="box-h">{{ __('General') }}</div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <label class="logo-pick" for="s_logo">@if($s['logo'])<img id="s_logo_prev" src="{{ asset('storage/'.$s['logo']) }}" alt="">@else<img id="s_logo_prev" alt="" hidden><x-icon name="image" :size="22" class="ph"/>@endif</label>
      <label for="s_logo" class="link-accent">{{ __('Upload logo') }}</label><input type="file" name="logo" id="s_logo" accept="image/*" hidden>
    </div>
    <div class="row g-3">
      <div class="col-md-6"><label class="lbl-s" for="system-name">{{ __('System name') }}</label><input id="system-name" class="fld" name="system_name" value="{{ old('system_name',$s['system_name']) }}" required></div>
      <div class="col-md-6"><label class="lbl-s" for="language">{{ __('Language') }}</label><select id="language" class="fld" name="language"><option value="km" @selected($s['language']==='km')>ខ្មែរ</option><option value="en" @selected($s['language']==='en')>English</option></select></div>
    </div>
  </div>
  <div class="box mb-3">
    <div class="box-h">{{ __('Notifications') }}</div>
    @foreach(['notify_registration'=>__('Notify on registration'),'notify_deadline'=>__('Remind 7 days before program ends'),'notify_weekly'=>__('Weekly reports to admin')] as $k=>$label)
      <div class="set-row"><span>{{ $label }}</span><label class="tg"><input type="checkbox" aria-label="{{ $label }}" name="{{ $k }}" value="1" @checked($s[$k]==='1')><span></span></label></div>
    @endforeach
  </div>
  @if($access['delete'])
  <div class="box danger mb-3">
    <x-icon name="alert" :size="24" class="t-bad"/>
    <div class="grow"><div class="t-bad fw-semibold">{{ __('Danger zone') }}</div><div class="muted">{{ __('Reset settings and clear notifications. Users, companies and programs will be preserved.') }}</div></div>
    <button type="button" class="btn-danger-line" data-bs-toggle="modal" data-bs-target="#resetModal">{{ __('Reset') }}</button>
  </div>
  @endif
  @if($access['edit'])
  <div class="d-flex justify-content-end"><button class="btn-blue-sm">{{ __('Save settings') }}</button></div>
  @endif
</form>

<div class="modal fade si-confirm" id="resetModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
  <form class="modal-content" method="post" action="{{ route('settings.reset') }}">@csrf<div class="modal-body">
    <h5 class="si-confirm-title">{{ __('Confirm') }}</h5>
    <p class="si-confirm-text">{{ __('On confirmation,') }} <strong class="text-danger">{{ __('Settings and notifications') }}</strong> {{ __('will be deleted') }}...</p>
    <div class="si-confirm-actions"><button type="button" class="btn si-btn-cancel-blue" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn si-btn-danger">{{ __('Accept') }}</button></div>
  </div></form>
</div></div>
@endsection
@push('scripts')
<script>
document.getElementById('s_logo').onchange=e=>{const f=e.target.files[0];if(!f)return;const i=document.getElementById('s_logo_prev');i.src=URL.createObjectURL(f);i.hidden=false;document.querySelector('.logo-pick .ph')?.remove();};
</script>
@endpush
