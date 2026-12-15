@extends('layouts.app')
@section('title',__('Excel import'))
@section('content')
@foreach($fields as $type=>$columns)
<section class="box record">
  <div class="record-head">
    <h2>{{ $type==='students'?__('Students'):__('Companies') }}</h2>
    <a class="btn-line" href="{{ route('imports.template',$type) }}"><x-icon name="download"/> {{ __('CSV template') }}</a>
  </div>
  <p class="muted">{{ __('First row') }} · {{ implode(', ',$columns) }}</p>
  <form class="entry" method="post" enctype="multipart/form-data" action="{{ route('imports.store') }}">
    @csrf <input type="hidden" name="type" value="{{ $type }}">
    <label>XLSX / CSV · 5 MB · {{ __('Up to 500 rows. Use the template.') }}<input type="file" name="sheet" accept=".xlsx,.csv" required></label>
    <button class="btn-blue">{{ __('Import') }}</button>
  </form>
</section>
@endforeach
<p class="muted">{{ __('Imported records are pending. After approval, students use Forgot password to set a password.') }}</p>
@endsection
