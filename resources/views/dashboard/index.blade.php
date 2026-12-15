@extends('layouts.app')
@section('title','ផ្ទាំងគ្រប់គ្រង')
@section('mainclass','pg-dash')
@section('content')
@php
  $max = max(25, (int) (ceil($chart->max('value') / 5) * 5));
  $W = 1060; $H = 330; $L = 60; $T = 18; $B = 290; $n = $chart->count(); $slot = ($W - $L - 20) / $n; $bw = 55;
  $acc = 0; $stops = [];
  foreach ($depts as $d) { $stops[] = $d['color'].' '.$acc.'% '.($acc + $d['pct']).'%'; $acc += $d['pct']; }
  $conic = $depts->isEmpty() ? '#e5e7eb 0 100%' : implode(',', $stops);
@endphp
<div class="dash-h" style="margin-top:36px">ស្ថិតិ</div>
<div class="dash-cards">
  <div class="dash-card"><h5>Intern សរុប:</h5><strong>{{ $stats['interns'] }}</strong></div>
  <div class="dash-card"><h5>Supervisor:</h5><strong>{{ $stats['supervisors'] }}</strong></div>
  <div class="dash-card"><h5>ក្រុមហ៊ុនដៃគូ:</h5><strong>{{ $stats['companies'] }}</strong></div>
  <div class="dash-card"><h5>កម្មវិធីកំពុងបើក:</h5><strong>{{ $stats['programs'] }}</strong></div>
  <div class="dash-card pend"><h5>រង់ចាំអនុម័ត</h5><strong>{{ $stats['pending'] }}</strong></div>
</div>

<div class="dash-h">ការចុះឈ្មោះ Intern តាមខែ</div>
<div class="dash-sec">
<svg class="bars-svg" viewBox="0 0 {{ $W }} {{ $H }}" xmlns="http://www.w3.org/2000/svg" font-family="'Noto Sans Khmer','Work Sans',sans-serif">
  <line x1="{{ $L }}" y1="{{ $T }}" x2="{{ $L }}" y2="{{ $B }}" stroke="#555"/>
  @for($v=0;$v<=$max;$v+=5)
    @php $y = $B - ($B-$T)*$v/$max; @endphp
    <line x1="{{ $L }}" y1="{{ $y }}" x2="{{ $W-20 }}" y2="{{ $y }}" stroke="#555" stroke-width="1"/>
    <text x="{{ $L-8 }}" y="{{ $y+4 }}" font-size="13" fill="#555" text-anchor="end">{{ $v }}</text>
  @endfor
  @foreach($chart as $i=>$c)
    @php $h = ($B-$T)*$c['value']/$max; $x = $L + $slot*$i + ($slot-$bw)/2; @endphp
    <rect x="{{ $x }}" y="{{ $B-$h }}" width="{{ $bw }}" height="{{ $h }}" rx="3" fill="#6e80ff"/>
    <text x="{{ $x+$bw/2 }}" y="{{ $B+22 }}" font-size="13" fill="#555" text-anchor="middle">{{ $c['label'] }}</text>
  @endforeach
</svg>
</div>

<div class="d-flex flex-wrap" style="gap:60px">
  <div class="dash-sec">
    <div class="dash-h">Intern តាមផ្នែក</div>
    <div class="pie-row">
      <div class="legend">@forelse($depts as $d)<div><i style="background:{{ $d['color'] }}"></i>{{ $d['name'] }} {{ $d['pct'] }}%</div>@empty<div>—</div>@endforelse</div>
      <div class="donut" style="background:conic-gradient({{ $conic }})"></div>
    </div>
  </div>
  <div class="dash-sec" style="min-width:300px">
    <div class="dash-h">ការជូនដំណឹងបន្ទាន់</div>
    <ul class="urgent">
      <li><x-icon name="clock" :size="22" style="color:#ff0000"/><span><b class="r">{{ $soon }}</b> កម្មវិធីជិត Deadline</span></li>
      <li><x-icon name="bell-off" :size="22" style="color:#ff0000"/><span><b class="b">{{ $later }}</b> កម្មវិធីជិត Deadline</span></li>
    </ul>
  </div>
</div>

<div class="dash-sec">
  <div class="dash-h">សកម្មភាពថ្មីៗ</div>
  <ul class="recent">
    <li><x-icon name="user-check" :size="24"/><span>Intern ថ្មី <span class="hl">{{ $newIntern?->name ?? '—' }}</span> បានចុះឈ្មោះ</span></li>
    <li><x-icon name="calendar-check" :size="24"/><span>កម្មវិធី <span class="hl">{{ $newProgram?->title ?? '—' }}</span> ត្រូវបានប្រកាស</span></li>
    <li><x-icon name="file" :size="24"/><span>របាយការណ៍ ចំនួន <span class="hl">{{ $reports }}</span> ត្រូវបានដាក់ស្នើ</span></li>
  </ul>
</div>
@endsection
