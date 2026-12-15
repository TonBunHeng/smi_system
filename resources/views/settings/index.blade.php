@extends('layouts.app') @section('title','ការកំណត់') @section('mainclass','pg-mod') @section('content')
<form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data" id="settingsForm">
  @csrf
  <div class="box mb-3">
    <div class="box-h">ទូទៅ</div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <label class="logo-pick" for="s_logo">@if($s['logo'])<img id="s_logo_prev" src="{{ asset('storage/'.$s['logo']) }}" alt="">@else<img id="s_logo_prev" alt="" hidden><x-icon name="image" :size="22" class="ph"/>@endif</label>
      <label for="s_logo" class="link-accent">ផ្ទុកឡូហ្គោ</label><input type="file" name="logo" id="s_logo" accept="image/*" hidden>
    </div>
    <div class="row g-3">
      <div class="col-md-6"><label class="lbl-s">ឈ្មោះប្រព័ន្ធ</label><input class="fld" name="system_name" value="{{ old('system_name',$s['system_name']) }}" required></div>
      <div class="col-md-6"><label class="lbl-s">ភាសា</label><select class="fld" name="language"><option value="km" @selected($s['language']==='km')>ខ្មែរ</option><option value="en" @selected($s['language']==='en')>English</option></select></div>
    </div>
  </div>
  <div class="box mb-3">
    <div class="box-h">ការជូនដំណឹង</div>
    @foreach(['notify_registration'=>'បង្កើតការជូនដំណឹងពេលមានការចុះឈ្មោះថ្មី','notify_deadline'=>'រំលឹកមុនកម្មវិធីផុតកំណត់ (៧ ថ្ងៃ)','notify_weekly'=>'របាយការណ៍ប្រចាំសប្តាហ៍ទៅ Admin'] as $k=>$label)
      <div class="set-row"><span>{{ $label }}</span><label class="tg"><input type="checkbox" name="{{ $k }}" value="1" @checked($s[$k]==='1')><span></span></label></div>
    @endforeach
  </div>
  <div class="box danger mb-3">
    <x-icon name="alert" :size="24" class="t-bad"/>
    <div class="grow"><div class="t-bad fw-semibold">តំបន់គ្រោះថ្នាក់</div><div class="muted">កំណត់ការកំណត់ឡើងវិញ និងលុបការជូនដំណឹងទាំងអស់ (មិនប៉ះពាល់អ្នកប្រើប្រាស់ ក្រុមហ៊ុន ឬកម្មវិធី)</div></div>
    <button type="button" class="btn-danger-line" data-bs-toggle="modal" data-bs-target="#resetModal">កំណត់ឡើងវិញ</button>
  </div>
  <div class="d-flex justify-content-end"><button class="btn-blue-sm">រក្សាទុកការកំណត់</button></div>
</form>

<div class="modal fade si-confirm" id="resetModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
  <form class="modal-content" method="post" action="{{ route('settings.reset') }}">@csrf<div class="modal-body">
    <h5 class="si-confirm-title">ផ្ទៀងផ្ទាត់</h5>
    <p class="si-confirm-text">ប្រសិនបើអ្នកចុច យល់ព្រម <strong class="text-danger">ការកំណត់ និងការជូនដំណឹង</strong> នឹងបាត់បង់...</p>
    <div class="si-confirm-actions"><button type="button" class="btn si-btn-cancel-blue" data-bs-dismiss="modal">បោះបង់</button><button class="btn si-btn-danger">យល់ស្រប</button></div>
  </div></form>
</div></div>
@endsection
@push('scripts')
<script>
document.getElementById('s_logo').onchange=e=>{const f=e.target.files[0];if(!f)return;const i=document.getElementById('s_logo_prev');i.src=URL.createObjectURL(f);i.hidden=false;document.querySelector('.logo-pick .ph')?.remove();};
</script>
@endpush
