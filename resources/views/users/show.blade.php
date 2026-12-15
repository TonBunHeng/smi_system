@extends('layouts.app') @section('mainclass','pg-show') @section('content')
@use('App\Support\Khmer')
<a class="back-btn" href="{{ route('users.index') }}"><x-icon name="arrow-left" :size="20"/> ត្រឡប់</a>
<div class="grey-card show-card">
  <div class="show-head">
    <img class="avatar user" src="{{ $user->avatar_url }}" alt="">
    <div>
      <h3>{{ $user->name }}</h3>
      <div class="sub"><span>{{ ucfirst($user->role) }}</span><span class="pill pill-{{ $user->status }}">{{ $user->status==='pending' ? 'រង់ចាំ' : Khmer::status($user->status) }}</span></div>
    </div>
    <div class="show-actions">
      <a class="btn-outline-blue" href="{{ route('users.index',['edit'=>$user->id]) }}"><x-icon name="edit" :size="18"/> កែសម្រួល</a>
      <form method="post" action="{{ route('users.suspend',$user) }}">@csrf<button class="btn-outline-red"><x-icon name="lock" :size="18"/> {{ $user->status==='inactive' ? 'បើកគណនីឡើងវិញ' : 'ផ្អាកគណនី' }}</button></form>
    </div>
  </div>
  <div class="info-grid">
    <div><span class="lbl">អ៊ីមែល</span><span class="val">{{ $user->email }}</span></div>
    <div><span class="lbl">លេខទូរស័ព្ទ</span><span class="val">{{ $user->phone ?: '—' }}</span></div>
    <div><span class="lbl">ចូលរួមចាប់ពី</span><span class="val">{{ Khmer::date($user->created_at) }}</span></div>
  </div>
</div>
<div class="stat3">
  <div class="box"><span>Intern ដែលគ្រប់គ្រង</span><strong>{{ $user->role==='supervisor' && $managed ? $managed : '-' }}</strong></div>
  <div class="box"><span>សកម្មភាពសរុប</span><strong>{{ $activity }}</strong></div>
  <div class="box"><span>ថ្ងៃធ្វើការ</span><strong>{{ $workDays }}</strong></div>
</div>
<div class="grey-card list-card">
  <h4>សកម្មភាពថ្មីៗ</h4>
  @if($recent)
  <div class="act-row"><x-icon name="plus-circle" :size="24"/><span>បានបង្កើតគណនី {{ ucfirst($recent->role) }} ថ្មី</span><span class="when">{{ $recent->created_at->isToday() ? 'ថ្ងៃនេះ' : Khmer::since($recent->created_at) }}</span></div>
  @endif
  @if($approved)
  <div class="act-row"><x-icon name="user-check" :size="24"/><span>បានអនុម័តពាក្យសុំចុះឈ្មោះ <span class="red">{{ Khmer::digits($approved) }}</span> នាក់</span><span class="when">{{ Khmer::since(now()->subDays(2)) }}</span></div>
  @endif
</div>
@endsection
