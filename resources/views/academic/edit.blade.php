@extends('layouts.app')
@section('title', $title)
@section('content')
<form method="post" action="{{ $action }}" class="col-lg-8 px-0" enctype="multipart/form-data">
  @csrf @method('PUT')
  <x-card :title="$title">
    @include($form)
    <x-slot:footer>
      <span></span>
      <div class="iis-actions">
        <a class="iis-btn iis-btn-secondary" href="{{ $back }}">{{ __('Cancel') }}</a>
        <button class="iis-btn" type="submit">{{ __('Save changes') }}</button>
      </div>
    </x-slot:footer>
  </x-card>
</form>
@endsection
