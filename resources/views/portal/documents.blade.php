@extends('layouts.app')
@section('title',__('Documents'))
@section('content')
@php($kinds=['cv'=>'CV','agreement'=>'Agreement','request'=>'Request letter','certificate'=>'Certificate','other'=>'Other'])
<form class="entry box record" method="post" action="{{ route('documents.store') }}" enctype="multipart/form-data">
@csrf @include('portal.selector')
<label>{{ __('Type') }}<select name="kind">@foreach($kinds as $key=>$kind)<option value="{{ $key }}">{{ __($kind) }}</option>@endforeach</select></label>
<label>{{ __('File') }} · PDF, DOCX, DOC, JPG, PNG · 5 MB<input type="file" name="file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"></label>
<button class="btn-blue">{{ __('Upload') }}</button>
</form>
<div class="box">
@forelse($documents as $doc)
  <div class="ledger"><div><strong>{{ $doc->name }}</strong><p class="muted">{{ __($kinds[$doc->kind]) }} · {{ $doc->registration->label }}</p></div>
    <a class="btn-line" href="{{ route('documents.download',$doc) }}"><x-icon name="download"/> {{ __('Download') }}</a>
    @if(($doc->uploaded_by===auth()->id() || auth()->user()->isAdministrator()) && $doc->registration->status==='approved')
      <form action="{{ route('documents.destroy',$doc) }}" method="post" data-confirm="{{ __('Delete this item?') }}">@csrf @method('DELETE')<button class="btn-danger-line">{{ __('Delete') }}</button></form>
    @endif
  </div>
@empty <p class="muted">{{ __('No data.') }}</p> @endforelse
{{ $documents->links('pagination::bootstrap-5') }}
</div>
@endsection
